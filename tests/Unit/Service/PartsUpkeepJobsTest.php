<?php
/**
 * The parts table's background upkeep.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Port\PartRows;
use CreativeBranding\SkateboardBuilder\Port\PartsUpkeep;
use CreativeBranding\SkateboardBuilder\Port\PriceContext;
use CreativeBranding\SkateboardBuilder\Service\PartsUpkeepJobs;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use PHPUnit\Framework\TestCase;

/**
 * PERF-1 and PERF-11 (D-1773).
 */
final class PartsUpkeepJobsTest extends TestCase {

	private const NOW = 1_800_000_000;

	/**
	 * Each part's row by ID: its read time.
	 *
	 * @var PartRows&object{read: array<int, int>, asked: list<array{string, int, int, int}>, purges: list<array{int, int}>}
	 */
	private PartRows $rows;

	private InMemoryKits $kits;

	private FakeQueue $queue;

	private PartsUpkeepJobs $jobs;

	protected function setUp(): void {
		$this->rows  = new class() implements PartRows {
			/** @var array<int, int> */
			public array $read = array();

			/** @var list<array{string, int, int, int}> */
			public array $asked = array();

			/** @var list<array{int, int}> */
			public array $purges = array();

			public function age( int $until ): void {
				foreach ( $this->read as $id => $at ) {
					$this->read[ $id ] = min( $at, $until );
				}
			}

			public function readBy( string $context, int $until, int $after, int $most ): array {
				$this->asked[] = array( $context, $until, $after, $most );
				$ids           = array_keys( array_filter( $this->read, static fn( int $at, int $id ): bool => $at <= $until && $id > $after, ARRAY_FILTER_USE_BOTH ) );
				sort( $ids );
				return array_slice( $ids, 0, $most );
			}

			public function purge( int $before, int $most ): int {
				$this->purges[] = array( $before, $most );
				$gone           = array_slice( array_keys( array_filter( $this->read, static fn( int $at ): bool => $at < $before ) ), 0, $most );
				foreach ( $gone as $id ) {
					unset( $this->read[ $id ] );
				}
				return count( $gone );
			}
		};
		$this->kits            = new InMemoryKits();
		$this->kits->forgotten = array( array( 0 ) );
		$this->queue           = new FakeQueue();
		$prices                = new class() implements PriceContext {
			public function key(): string {
				return 'ctx';
			}
		};
		$this->jobs            = new PartsUpkeepJobs( $this->kits, $this->rows, $prices, $this->queue, new FakeClock( self::NOW ) );
	}

	public function test_the_refill_reads_again_a_batch_of_aged_rows_of_its_own_context_and_queues_the_next(): void {
		$aged = self::NOW - PartsUpkeep::AGED;
		foreach ( range( 1, PartsUpkeep::BATCH + 3 ) as $id ) {
			$this->rows->read[ $id ] = $aged;
		}
		$this->rows->read[ 900 ] = $aged + 1;

		$this->jobs->refill( 0 );

		self::assertSame( array( array( 'ctx', $aged, 0, PartsUpkeep::BATCH ) ), $this->rows->asked, 'aged two hours or more, after none' );
		self::assertSame( array( range( 1, PartsUpkeep::BATCH ) ), $this->kits->warmed );
		self::assertSame( 1, $this->queue->plain[ PartsUpkeep::REFILL ] ?? 0, 'the next batch' );
		self::assertSame( array( 'after' => PartsUpkeep::BATCH ), $this->queue->args[ PartsUpkeep::REFILL ] ?? null, 'after the last part read' );

		$this->jobs->refill( PartsUpkeep::BATCH );
		self::assertSame( array( PartsUpkeep::BATCH + 1, PartsUpkeep::BATCH + 2, PartsUpkeep::BATCH + 3 ), $this->kits->warmed[1] ?? null, 'and not the row read since' );
		self::assertSame( 1, $this->queue->plain[ PartsUpkeep::REFILL ], 'a batch not full is the last' );

		$this->jobs->refill( 1000 );
		self::assertCount( 2, $this->kits->warmed, 'nothing left: nothing read' );
		$this->jobs->refill( -5 );
		self::assertSame( 0, $this->rows->asked[3][2] ?? null, 'a cursor below none starts at none' );
	}

	public function test_the_purge_deletes_the_rows_unread_for_a_day_a_batch_at_a_time(): void {
		$old = self::NOW - PartsUpkeep::UNREAD - 1;
		foreach ( range( 1, PartsUpkeep::BATCH * 2 + 1 ) as $id ) {
			$this->rows->read[ $id ] = $old;
		}
		$this->rows->read[ 5000 ] = self::NOW - PartsUpkeep::UNREAD;

		self::assertSame( PartsUpkeep::BATCH * 2 + 1, $this->jobs->purge() );
		self::assertSame( array( 5000 ), array_keys( $this->rows->read ), 'read within the day' );
		self::assertSame( array_fill( 0, 3, array( self::NOW - PartsUpkeep::UNREAD, PartsUpkeep::BATCH ) ), $this->rows->purges, 'until a batch is not full' );
	}

	public function test_a_purge_stops_after_its_most_runs(): void {
		foreach ( range( 1, PartsUpkeep::BATCH * ( PartsUpkeepJobs::PURGE_RUNS + 1 ) ) as $id ) {
			$this->rows->read[ $id ] = 0;
		}
		self::assertSame( PartsUpkeep::BATCH * PartsUpkeepJobs::PURGE_RUNS, $this->jobs->purge() );
		self::assertCount( PartsUpkeepJobs::PURGE_RUNS, $this->rows->purges );
		self::assertCount( PartsUpkeep::BATCH, $this->rows->read, 'the rest wait a day' );
	}
}
