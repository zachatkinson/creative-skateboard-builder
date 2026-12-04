<?php
/**
 * The parts' rows, kept between requests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\KeptPartFacts;
use CreativeBranding\SkateboardBuilder\Port\PartFacts;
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
	 * @var PartFacts&object{calls: list<string>}
	 */
	private PartFacts $facts;

	private FakeClock $clock;

	protected function setUp(): void {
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

			public function of( string $context, int ...$ids ): array {
				return array();
			}

			public function replace( string $context, array $ids, array $facts ): void {}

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
}
