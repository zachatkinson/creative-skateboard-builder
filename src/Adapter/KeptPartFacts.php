<?php
/**
 * The parts' rows, kept between requests.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Support\Cast;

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
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PartFacts $facts What is kept of each part.
	 */
	public function __construct( private PartFacts $facts ) {}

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
		if ( false === has_action( 'shutdown', array( $this, 'settle' ) ) ) {
			add_action( 'shutdown', array( $this, 'settle' ), 10, 0 );
		}
		if ( array() === $ids ) {
			$this->every = true;
			return;
		}
		_prime_post_caches( $ids, false, false );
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
		$moved       = array_values( $this->moved );
		$every       = $this->every;
		$this->moved = array();
		$this->every = false;
		if ( $every ) {
			$this->facts->forgetAll();
		} elseif ( array() !== $moved ) {
			$this->facts->forget( ...$moved );
		}
	}

	/**
	 * These products' rows in a price context, each missing or stale one read from the shop and kept again.
	 *
	 * @since 1.7.0
	 *
	 * @param string                                     $context The price context.
	 * @param int                                        $now     The time, a UTC timestamp.
	 * @param list<int>                                  $ids     Products' IDs.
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
		$said = $read( array_values( $missing ) );
		$this->facts->replace( $context, array_values( $missing ), array_values( $said ) );
		// What was kept of them and of their variations gives way to what was read.
		return array_filter( $kept, static fn( PartFact $fact ): bool => ! isset( $missing[ $fact->id ] ) && ! isset( $missing[ $fact->of ] ) ) + $said;
	}

	/**
	 * Keep these products' rows as read, after what moved is forgotten, so the rows written here are not deleted
	 * with it when the request ends.
	 *
	 * @since 1.7.0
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
