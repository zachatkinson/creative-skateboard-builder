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
use PHPUnit\Framework\TestCase;

/**
 * PERF-1 (D-1773): rows aged at the end of a request are read again in the background by a refill job, which a copy
 * made with a queue asks for. The integration suite's KeptPartFactsTest proves the rest against the table.
 */
final class KeptPartFactsTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_actions'] );
	}

	public function test_a_copy_with_a_queue_asks_for_the_refill_and_the_rows_it_was_made_from_do_not(): void {
		$rows  = new class() implements PartRows {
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
		$facts = $this->createStub( PartFacts::class );
		$clock = new FakeClock();
		$queue = new FakeQueue();
		$plain = new KeptPartFacts( $facts, $clock, $rows );
		$queued = $plain->withQueue( $queue );

		$plain->ageAll();
		$plain->settle();
		self::assertSame( array( $clock->now()->getTimestamp() - PartsUpkeep::AGED ), $rows->aged, 'aged' );
		self::assertSame( array(), $queue->distinct, 'and no refill asked for: the rows are read again as requests need them' );

		$queued->ageAll();
		$queued->settle();
		self::assertSame( array( array( PartsUpkeep::REFILL, array( 'after' => 0 ) ) ), $queue->distinct );
	}
}
