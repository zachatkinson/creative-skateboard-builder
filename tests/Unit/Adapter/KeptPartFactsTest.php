<?php
/**
 * The parts' rows, kept between requests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\KeptPartFacts;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
use CreativeBranding\SkateboardBuilder\Port\PartMarks;
use CreativeBranding\SkateboardBuilder\Port\PartRows;
use CreativeBranding\SkateboardBuilder\Port\PartsUpkeep;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * PERF-1 (D-1773): every row is aged when the request ends, once, and read again in the background by a refill job,
 * which a copy made with a queue asks for; with no clock or no rows to age, every row is deleted, as before 1.7.0.
 * The integration suite's KeptPartFactsTest proves the rest against the table.
 */
#[CoversClass( KeptPartFacts::class )]
final class KeptPartFactsTest extends TestCase {

	/**
	 * The rows by their read time: each age() asked.
	 *
	 * @var PartRows&object{aged: list<int>}
	 */
	private PartRows $rows;

	/**
	 * The rows: each call that deletes them.
	 *
	 * @var PartFacts&object{calls: list<string>, held: array<int, PartFact>, replaced: list<array{string, array<mixed>, array<mixed>}>}
	 */
	private PartFacts $facts;

	private FakeClock $clock;

	/**
	 * The forget marks: each taken, and what a test says moved before they are asked again.
	 *
	 * @var PartMarks&object{marked: list<list<int>>, moving: list<int>, all: bool}
	 */
	private PartMarks $marks;

	protected function setUp(): void {
		// Cleared before as well as after, so the records the tests read exactly hold their own calls alone (ALL-K-5).
		unset( $GLOBALS['cbuild_test_actions'], $GLOBALS['cbuild_test_post_parents'], $GLOBALS['cbuild_test_primed'] );
		$this->rows  = new class() implements PartRows {
			/** @var list<int> */
			public array $aged = array();

			public function age( int $until ): void {
				$this->aged[] = $until;
			}

			public function readBy( string $context, int $until, int $after, int $most ): array {
				return array();
			}

			public function purge( int $before, int $most ): int {
				return 0;
			}
		};
		$this->facts = new class() implements PartFacts {
			/** @var list<string> */
			public array $calls = array();

			/** @var array<int, PartFact> */
			public array $held = array();

			/** @var list<array{string, array<mixed>, array<mixed>}> */
			public array $replaced = array();

			public function of( string $context, int ...$ids ): array {
				$this->calls[] = 'of ' . $context . ' ' . implode( ',', $ids );
				return array_filter( $this->held, static fn( PartFact $fact ): bool => in_array( $fact->id, $ids, true ) || in_array( $fact->of, $ids, true ) );
			}

			public function replace( string $context, array $ids, array $facts ): void {
				$this->replaced[] = array( $context, $ids, $facts );
			}

			public function forget( int ...$ids ): void {
				$this->calls[] = 'forget ' . implode( ',', $ids );
			}

			public function forgetAll(): void {
				$this->calls[] = 'forgetAll';
			}

			public function kept( string $context, int ...$ids ): array {
				return array();
			}

			public function keep( string $context, string $column, array $values ): void {}

			public function clear( int ...$ids ): void {}
		};
		$this->clock = new FakeClock();
		$this->marks = new class() implements PartMarks {
			/** @var list<list<int>> */
			public array $marked = array();

			/** @var list<int> The products a forget moves between the read and the write. */
			public array $moving = array();

			/** Whether a forget of every row lands between the read and the write. */
			public bool $all = false;

			public function marks( int ...$ids ): array {
				$this->marked[] = $ids;
				$after          = count( $this->marked ) > 1;
				$marks          = array( 0 => $after && $this->all ? 'every again' : 'every' );
				foreach ( $ids as $id ) {
					$marks[ $id ] = $after && in_array( $id, $this->moving, true ) ? 'moved' : 'mark';
				}
				return $marks;
			}
		};
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_actions'], $GLOBALS['cbuild_test_post_parents'], $GLOBALS['cbuild_test_primed'] );
	}

	public function test_a_copy_with_a_queue_asks_for_the_refill_and_the_rows_it_was_made_from_do_not(): void {
		$queue  = new FakeQueue();
		$plain  = new KeptPartFacts( $this->facts, $this->clock, $this->rows );
		$queued = $plain->withQueue( $queue );

		$plain->ageAll();
		$plain->settle();
		self::assertSame( array( $this->clock->now()->getTimestamp() - PartsUpkeep::AGED ), $this->rows->aged, 'aged' );
		self::assertSame( array(), $queue->distinct, 'and no refill asked for: the rows are read again as requests need them' );

		$queued->ageAll();
		$queued->settle();
		self::assertSame( array( array( PartsUpkeep::REFILL, array( 'after' => 0 ) ) ), $queue->distinct );
		self::assertSame( array(), $this->facts->calls, 'aged, none deleted' );
	}

	public function test_the_rows_are_settled_once_when_the_request_ends_however_often_they_are_aged(): void {
		$kept = new KeptPartFacts( $this->facts, $this->clock, $this->rows );
		$kept->ageAll();
		$kept->ageAll();
		self::assertSame( array( array( array( $kept, 'settle' ), 10, 0 ) ), $GLOBALS['cbuild_test_actions']['shutdown'] ?? null );

		$kept->settle();
		$kept->settle();
		self::assertCount( 1, $this->rows->aged, 'the second settle has nothing left to do' );
		self::assertSame( array(), $this->facts->calls, 'and nothing to delete' );
	}

	public function test_what_moved_is_deleted_with_its_parent_once_and_not_again_where_every_row_is(): void {
		$GLOBALS['cbuild_test_post_parents'] = array( 6 => 5, 8 => 1 );
		$kept                                = new KeptPartFacts( $this->facts, $this->clock, $this->rows );
		$kept->forget( 6, 7, 8 );
		$kept->forget( 6 );
		self::assertSame( array( array( array( $kept, 'settle' ), 10, 0 ) ), $GLOBALS['cbuild_test_actions']['shutdown'] ?? null, 'settled when the request ends, once' );
		self::assertSame( array( array( array( 6, 7, 8 ), false, false ), array( array( 6 ), false, false ) ), $GLOBALS['cbuild_test_primed'] ?? null, 'the posts read for their parents, with no terms or meta' );
		$kept->settle();
		self::assertSame( array( 'forget 6,5,7,8,1' ), $this->facts->calls, 'each variation and its parent, each once, the first post too' );

		$this->facts->calls = array();
		$kept->forget( 7 );
		$kept->forget();
		self::assertCount( 3, $GLOBALS['cbuild_test_primed'], 'no post read for every row' );
		$kept->settle();
		self::assertSame( array( 'forgetAll' ), $this->facts->calls, 'every row, and the product moved with them' );
		$kept->settle();
		self::assertSame( array( 'forgetAll' ), $this->facts->calls, 'once' );
	}

	public function test_with_no_clock_or_no_rows_to_age_every_row_is_deleted_as_before_1_7_0(): void {
		foreach ( array( new KeptPartFacts( $this->facts ), new KeptPartFacts( $this->facts, $this->clock ), new KeptPartFacts( $this->facts, null, $this->rows ) ) as $kept ) {
			$kept->ageAll();
			$kept->settle();
			$kept->settle();
		}
		self::assertSame( array( 'forgetAll', 'forgetAll', 'forgetAll' ), $this->facts->calls, 'once each' );
		self::assertSame( array(), $this->rows->aged );
	}

	/**
	 * A part's row, read at a moment.
	 *
	 * @param int $id      The part.
	 * @param int $read_at When it was read.
	 * @param int $of      Its product, for a variation.
	 */
	private static function fact( int $id, int $read_at, int $of = 0 ): PartFact {
		return new PartFact( $id, $of, true, '', 100, true, null, array(), array(), $read_at );
	}

	public function test_fresh_rows_are_given_as_kept_and_nothing_is_read(): void {
		$now               = 1_800_000_000;
		$this->facts->held = array(
			1 => self::fact( 1, $now ),
			2 => self::fact( 2, $now - 60 ),
		);
		$kept              = new KeptPartFacts( $this->facts, $this->clock, $this->rows );
		$read              = static function (): array {
			throw new \LogicException( 'nothing is missing, so nothing is read' );
		};

		self::assertSame( $this->facts->held, $kept->fresh( 'card', $now, array( 1, 2 ), $read ) );
		self::assertSame( array(), $this->facts->replaced );
	}

	public function test_a_missing_or_stale_row_is_read_kept_and_given_in_place_of_what_was_kept_of_it_and_its_variations(): void {
		$now               = 1_800_000_000;
		$this->facts->held = array(
			1 => self::fact( 1, $now ),
			2 => self::fact( 2, $now - 2 * HOUR_IN_SECONDS ),
			9 => self::fact( 9, $now, 2 ),
		);
		$kept              = new KeptPartFacts( $this->facts, $this->clock, $this->rows );
		$kept->forget( 7 );
		$asked = null;
		$said  = array(
			2  => self::fact( 2, $now ),
			3  => self::fact( 3, $now ),
			10 => self::fact( 10, $now, 3 ),
		);
		$read  = static function ( array $missing ) use ( &$asked, $said ): array {
			$asked = $missing;
			return $said;
		};

		$fresh = $kept->fresh( 'card', $now, array( 1, 2, 3 ), $read );

		self::assertSame( array( 'forget 7', 'of card 1,2,3' ), $this->facts->calls, 'what moved is settled before the rows are read' );
		self::assertSame( array( 2, 3 ), $asked, 'the stale row and the missing one, as a list' );
		self::assertSame( array( array( 'card', array( 2, 3 ), array_values( $said ) ) ), $this->facts->replaced, 'kept as lists' );
		self::assertSame(
			array(
				1  => $this->facts->held[1],
				2  => $said[2],
				3  => $said[3],
				10 => $said[10],
			),
			$fresh,
			'the stale row and its variation give way to what was read'
		);
	}

	public function test_a_row_is_stale_an_hour_and_a_minute_for_each_of_its_ids_sixtieths_after_it_was_read(): void {
		$now  = 1_800_000_000;
		$kept = new KeptPartFacts( $this->facts, $this->clock, $this->rows );
		$read = static fn( array $missing ): array => array_map( static fn( int $id ): PartFact => self::fact( $id, $now ), array_combine( $missing, $missing ) );

		$this->facts->held = array(
			61  => self::fact( 61, $now - HOUR_IN_SECONDS - 60 ),
			62  => self::fact( 62, $now - HOUR_IN_SECONDS - 119 ),
			120 => self::fact( 120, $now - HOUR_IN_SECONDS + 1 ),
		);
		$kept->fresh( 'card', $now, array( 61, 62, 120 ), $read );
		self::assertSame( array( 61 ), $this->facts->replaced[0][1], 'at its hour and a minute, 61 is stale; a second short of its hour and two, 62 is not; 120 has an hour, and a second of it is left' );

		$this->facts->replaced = array();
		$this->facts->held     = array( 61 => self::fact( 61, $now - HOUR_IN_SECONDS - 59 ) );
		$fresh                 = $kept->fresh( 'card', $now, array( 61 ), $read );
		self::assertSame( array(), $this->facts->replaced, 'a second short of its hour and a minute' );
		self::assertSame( $this->facts->held, $fresh );
	}

	public function test_rows_read_elsewhere_are_kept_after_what_moved_is_settled(): void {
		$kept = new KeptPartFacts( $this->marked(), $this->clock, $this->rows );
		$kept->forget( 4 );
		$read = array(
			4 => self::fact( 4, 5 ),
			6 => self::fact( 6, 5 ),
		);
		$kept->keep( 'card', array( 4, 6 ), $read );
		self::assertSame( array( 'forget 4' ), $this->facts->calls );
		self::assertSame( array( array( 'card', array( 4, 6 ), array_values( $read ) ) ), $this->facts->replaced );
		self::assertSame( array(), $this->marks->marked, 'as given: 1.12.0 calls it with what it read (D-208)' );
	}

	public function test_a_missing_rows_marks_are_taken_before_its_read_and_asked_again_at_its_write(): void {
		$now  = 1_800_000_000;
		$kept = new KeptPartFacts( $this->marked(), $this->clock, $this->rows );
		$kept->forget( 9 );
		$this->marks->moving = array( 7 );
		$said                = array(
			5 => self::fact( 5, $now ),
			6 => self::fact( 6, $now, 5 ),
			7 => self::fact( 7, $now ),
			8 => self::fact( 8, $now, 7 ),
		);
		$fresh               = $kept->fresh(
			'card',
			$now,
			array( 5, 7 ),
			function () use ( $said ): array {
				self::assertSame( array( 'forget 9', 'of card 5,7' ), $this->facts->calls, 'after what moved is settled' );
				self::assertSame( array( array( 5, 7 ) ), $this->marks->marked, 'the marks are taken before the read, and asked again only after it' );
				return $said;
			}
		);
		self::assertSame( array( array( 5, 7 ), array( 5, 7 ) ), $this->marks->marked, 'asked again at the write' );
		self::assertSame( array( array( 'card', array( 5 ), array( $said[5], $said[6] ) ) ), $this->facts->replaced, 'which leaves out the product forgotten while it was read, and its variation (#392)' );
		self::assertSame( $said, $fresh, 'the request still answers with all it read' );
	}

	// TST-3's unit half: a forget of every row while the products are read moves every one of them (SRV-3: the
	// comparison is this class's now).
	public function test_where_every_row_was_forgotten_while_read_nothing_is_kept(): void {
		$now              = 1_800_000_000;
		$kept             = new KeptPartFacts( $this->marked(), $this->clock, $this->rows );
		$this->marks->all = true;
		$said             = array(
			5 => self::fact( 5, $now ),
			6 => self::fact( 6, $now, 5 ),
		);
		self::assertSame( $said, $kept->fresh( 'card', $now, array( 5, 7 ), static fn(): array => $said ) );
		self::assertSame( array( array( 'card', array(), array() ) ), $this->facts->replaced );
	}

	public function test_each_product_forgotten_while_read_is_left_out(): void {
		$now                 = 1_800_000_000;
		$kept                = new KeptPartFacts( $this->marked(), $this->clock, $this->rows );
		$this->marks->moving = array( 5, 7 );
		$said                = array(
			5 => self::fact( 5, $now ),
			6 => self::fact( 6, $now ),
			7 => self::fact( 7, $now ),
		);
		$kept->fresh( 'card', $now, array( 5, 6, 7 ), static fn(): array => $said );
		self::assertSame( array( array( 'card', array( 6 ), array( $said[6] ) ) ), $this->facts->replaced );
	}

	public function test_where_none_moved_all_that_was_read_is_kept(): void {
		$now  = 1_800_000_000;
		$kept = new KeptPartFacts( $this->marked(), $this->clock, $this->rows );
		$said = array( 5 => self::fact( 5, $now ) );
		$kept->fresh( 'card', $now, array( 5 ), static fn(): array => $said );
		self::assertSame( array( array( 'card', array( 5 ), array( $said[5] ) ) ), $this->facts->replaced );
	}

	public function test_with_a_table_that_keeps_no_marks_what_was_read_is_kept_as_before(): void {
		$now                 = 1_800_000_000;
		$kept                = new KeptPartFacts( $this->facts, $this->clock, $this->rows );
		$this->marks->moving = array( 5 );
		$said                = array( 5 => self::fact( 5, $now ) );
		$kept->fresh( 'card', $now, array( 5 ), static fn(): array => $said );
		self::assertSame( array( array( 'card', array( 5 ), array( $said[5] ) ) ), $this->facts->replaced );
		self::assertSame( array(), $this->marks->marked );
	}

	/**
	 * The rows and their forget marks as one table, as `PartFactsRepository` is: each call goes to the fakes.
	 */
	private function marked(): PartFacts&PartMarks {
		return new class( $this->facts, $this->marks ) implements PartFacts, PartMarks {
			public function __construct( private PartFacts $facts, private PartMarks $marks ) {}

			public function of( string $context, int ...$ids ): array {
				return $this->facts->of( $context, ...$ids );
			}

			public function replace( string $context, array $ids, array $facts ): void {
				$this->facts->replace( $context, $ids, $facts );
			}

			public function forget( int ...$ids ): void {
				$this->facts->forget( ...$ids );
			}

			public function forgetAll(): void {
				$this->facts->forgetAll();
			}

			public function kept( string $context, int ...$ids ): array {
				return $this->facts->kept( $context, ...$ids );
			}

			public function keep( string $context, string $column, array $values ): void {
				$this->facts->keep( $context, $column, $values );
			}

			public function clear( int ...$ids ): void {
				$this->facts->clear( ...$ids );
			}

			public function marks( int ...$ids ): array {
				return $this->marks->marks( ...$ids );
			}
		};
	}
}
