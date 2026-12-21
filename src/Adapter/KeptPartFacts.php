<?php
/**
 * The parts' rows, kept between requests.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Port\PartMarks;
use CreativeBranding\SkateboardBuilder\Port\PartRows;
use CreativeBranding\SkateboardBuilder\Port\PartsUpkeep;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Primed;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps the parts' rows (D-116): what moved in a request is forgotten once, when it ends or before a row is read, and
 * a row missing or past its hour is read from the shop again (S4-5).
 *
 * @since 1.7.0
 */
final class KeptPartFacts {

	/**
	 * The products whose rows are to be deleted when the request ends, by ID.
	 *
	 * @var array<int, int>
	 */
	private array $moved = array();

	/**
	 * Whether every row is to be deleted when the request ends.
	 *
	 * @var bool
	 */
	private bool $every = false;

	/**
	 * Whether every row is to be aged when the request ends, and read again in the background (D-1773).
	 *
	 * @var bool
	 */
	private bool $aged = false;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PartFacts     $facts What is kept of each part.
	 * @param Clock|null    $clock Now, for the age; with none, or no rows, every row is deleted, as before 1.7.0.
	 * @param PartRows|null $rows  The same rows by their read time, which ages them (D-1773).
	 */
	public function __construct( private PartFacts $facts, private ?Clock $clock = null, private ?PartRows $rows = null ) {}

	/**
	 * The queue, for the refill; with none, aged rows are read again as requests need them.
	 *
	 * @var Queue|null
	 */
	private ?Queue $queue = null;

	/**
	 * A copy that queues the refill of the rows it ages (D-1773).
	 *
	 * @since 1.7.0
	 *
	 * @param Queue $queue The queue.
	 */
	public function withQueue( Queue $queue ): self {
		$copy        = clone $this;
		$copy->queue = $queue;
		return $copy;
	}

	/**
	 * Mark every row to be aged when the request ends, in every price context, and read again in the background: a
	 * brand's slug or an attribute's values may read differently in any of them (PERF-1, D-1773). Each keeps its look
	 * and card, as a forget of one product's facts does (D-289).
	 *
	 * @since 1.7.0
	 */
	public function ageAll(): void {
		$this->atShutdown();
		$this->aged = true;
	}

	/**
	 * Mark these products' rows to be deleted when the request ends, or every row when none is named. A variation the
	 * table has not met yet still changes what its parent's row answers for, so its parent is marked too, every post
	 * read in one query (S12-12). The delete is asked for here, at shutdown, once (C-68).
	 *
	 * @since 1.7.0
	 *
	 * @param int ...$ids Products' and variations' IDs.
	 */
	public function forget( int ...$ids ): void {
		$this->atShutdown();
		if ( array() === $ids ) {
			$this->every = true;
			return;
		}
		Primed::posts( $ids, false, false );
		foreach ( $ids as $id ) {
			$this->moved[ $id ] = $id;
			$parent             = Cast::int( wp_get_post_parent_id( $id ) );
			if ( $parent > 0 ) {
				$this->moved[ $parent ] = $parent;
			}
		}
	}

	/**
	 * Delete the rows of what moved, in one go: a product's save tells of the same product a dozen times over, once
	 * for each taxonomy it sets, and a row is deleted once.
	 *
	 * @since 1.7.0
	 */
	public function settle(): void {
		$moved       = $this->moved;
		$every       = $this->every;
		$aged        = $this->aged;
		$this->moved = array();
		$this->every = false;
		$this->aged  = false;
		if ( $every || ( $aged && ! $this->age() ) ) {
			$this->facts->forgetAll();
			return;
		}
		if ( array() !== $moved ) {
			$this->facts->forget( ...$moved );
		}
	}

	/**
	 * These products' rows in a price context, each missing or stale one read from the shop and kept again, unless the
	 * shop forgot it while it was read (#392, D-3875).
	 *
	 * @since 1.7.0
	 *
	 * @param string                                     $context The price context.
	 * @param int                                        $now     The time, a UTC timestamp.
	 * @param array<int>                                 $ids     Products' IDs.
	 * @param (Closure(list<int>): array<int, PartFact>) $read What the shop says now of products.
	 * @return array<int, PartFact> By ID, with their variations'.
	 */
	public function fresh( string $context, int $now, array $ids, Closure $read ): array {
		$this->settle();
		$kept    = $this->facts->of( $context, ...$ids );
		$missing = array();
		foreach ( $ids as $id ) {
			if ( ! isset( $kept[ $id ] ) || self::stale( $kept[ $id ], $now ) ) {
				$missing[ $id ] = $id;
			}
		}
		if ( array() === $missing ) {
			return $kept;
		}
		$table = $this->marks();
		$marks = $table?->marks( ...array_values( $missing ) ) ?? array();
		$said  = $read( array_values( $missing ) );
		$this->write( $context, array_values( $missing ), $said, $table, $marks );
		// What was kept of them and of their variations gives way to what was read.
		return array_filter( $kept, static fn( PartFact $fact ): bool => ! isset( $missing[ $fact->id ] ) && ! isset( $missing[ $fact->of ] ) ) + $said;
	}

	/**
	 * Keep these products' rows as read, after what moved is forgotten, so the rows written here are not deleted
	 * with it when the request ends. What was read before this call may be older than a forget another request made
	 * meanwhile, so this release's own code keeps a read through `fresh()`, which takes the forget marks first (#392,
	 * D-3875).
	 *
	 * @since 1.7.0
	 * @api 1.12.0's `WooKitCache::warm()` calls it across an update (D-208).
	 *
	 * @param string               $context The price context.
	 * @param list<int>            $ids     Products' IDs.
	 * @param array<int, PartFact> $read    What the shop says now of them.
	 */
	public function keep( string $context, array $ids, array $read ): void {
		$this->settle();
		$this->facts->replace( $context, $ids, array_values( $read ) );
	}

	/**
	 * Keep what was read of these products, but of each the shop forgot while it was read: that one is left as the
	 * forget left it, to be read again by the next request (#392, D-3875). The marks are asked again just before the
	 * write, so the window left is two statements, not a request.
	 *
	 * @param string               $context The price context.
	 * @param list<int>            $ids     Products' IDs.
	 * @param array<int, PartFact> $said    What was read of them and of their variations.
	 * @param PartMarks|null       $table   The table's forget marks; null where it keeps none.
	 * @param array<int, string>   $marks   Their forget marks before the read.
	 */
	private function write( string $context, array $ids, array $said, ?PartMarks $table, array $marks ): void {
		$moved = null === $table ? array() : self::moved( $ids, $marks, $table->marks( ...$ids ) );
		if ( array() !== $moved ) {
			$ids  = array_values( array_diff( $ids, $moved ) );
			$said = array_filter( $said, static fn( PartFact $fact ): bool => ! in_array( $fact->id, $moved, true ) && ! in_array( $fact->of, $moved, true ) );
		}
		$this->facts->replace( $context, $ids, array_values( $said ) );
	}

	/**
	 * The products whose forget mark is not what was taken before their read, asked of the table now: each of them
	 * where every product's moved. The comparison is this class's rule; the table keeps the marks (the 1.13.0 release
	 * audit's SRV-3).
	 *
	 * @param list<int>          $ids   The products read.
	 * @param array<int, string> $marks Their marks before the read, by ID, and every product's under 0.
	 * @param array<int, string> $now   Their marks now, the same way.
	 * @return list<int>
	 */
	private static function moved( array $ids, array $marks, array $now ): array {
		if ( ( $marks[0] ?? '' ) !== ( $now[0] ?? '' ) ) {
			return $ids;
		}
		$moved = array();
		foreach ( $ids as $id ) {
			if ( ( $now[ $id ] ?? '' ) !== ( $marks[ $id ] ?? '' ) ) {
				$moved[] = $id;
			}
		}
		return $moved;
	}

	/**
	 * Settle what moved when the request ends, asked once however often a row is aged or forgotten (the 1.13.0 release
	 * audit's SRV-16).
	 */
	private function atShutdown(): void {
		if ( false === has_action( 'shutdown', array( $this, 'settle' ) ) ) {
			add_action( 'shutdown', array( $this, 'settle' ), 10, 0 );
		}
	}

	/**
	 * The products' forget marks, where the table keeps them (#392, D-3875): a table of 1.12.0's does not, and what
	 * was read is then kept as it was.
	 */
	private function marks(): ?PartMarks {
		return $this->facts instanceof PartMarks ? $this->facts : null;
	}

	/**
	 * Age every row to past its time and queue the refill. False where the rows cannot be aged here.
	 *
	 * @return bool
	 */
	private function age(): bool {
		if ( null === $this->clock || null === $this->rows ) {
			return false;
		}
		$this->rows->age( $this->clock->now()->getTimestamp() - PartsUpkeep::AGED );
		// From the first part, beside any refill under way: one that is half done walks on past what it read.
		$this->queue?->enqueueDistinct( PartsUpkeep::REFILL, array( 'after' => 0 ) );
		return true;
	}

	/**
	 * How long a row is believed: an hour, and up to an hour more by the part's ID, so that rows read together do
	 * not all go out of date together. What WooCommerce is told of is forgotten at once (`Hooks\CardHooks`); this
	 * is for what it is not told of.
	 *
	 * @param PartFact $fact A row.
	 * @param int      $now  The time, a UTC timestamp.
	 */
	private static function stale( PartFact $fact, int $now ): bool {
		return $now - $fact->readAt >= HOUR_IN_SECONDS + ( $fact->id % 60 ) * MINUTE_IN_SECONDS;
	}
}
