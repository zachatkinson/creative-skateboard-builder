<?php
/**
 * A placement's budget.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Benchmark;

use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Tests\Support\BenchmarkReport;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\SendsPlacements;

/**
 * M20's item 6, A4 (D-2682): a placement, as the editor sends one every 150 ms while the shopper drags (D-2151). The
 * route reads no image: it checks the graphic is the visitor's, the deck the kit's, counts the placement against its
 * own limit, works out the resolution and the safe area, keeps the placement with the visit and answers the editor's
 * view. Run by `composer test:benchmark:integration`, with Xdebug off.
 *
 * Held as the state route is (D-124, D-171): the queries everywhere, at most `QUERIES` a placement, and the p95 time to
 * `BUDGET`, scaled on a shared runner. What the shopper needs is the editor's beat, 150 ms, so the view never falls
 * behind their finger; a budget there would let a placement start reading the image unseen, so the budget is held near
 * what it measures instead.
 */
final class GraphicPlacementBenchmarkTest extends CartTestCase {

	use BenchmarkReport;

	use SendsPlacements;

	/**
	 * The p95 budget, in milliseconds: 4.1 ms measured on lane 2 on 9 December 2026, a little over twice that (D-2682).
	 */
	private const BUDGET = 10.0;

	/**
	 * The most queries a placement makes: the placements' count read and written (2) and the visit's session written
	 * (1). Ten as measured on 9 December 2026 (D-2682), seven of them the kit's build worked out to check the deck is
	 * its deck step's; from the release audit's PERF-4 the one deck is read, here from what the request keeps (D-3055).
	 */
	private const QUERIES = 3;

	/**
	 * The most queries the first placement of a visit makes, with every cache emptied: what a shopper's first touch
	 * after a cache flush pays once, before the drag's `QUERIES` each, on each kind of object cache, as
	 * StateRouteBenchmarkTest holds the state route's (D-3630). Without a persistent cache, 30 measured on lane 3 on
	 * 14 December 2026, and a margin of two (the 1.10.0 audit's ALL-L-3, D-3462). Under Redis 8.10 with Redis Object
	 * Cache 3.0.1, 27 measured on lane 2 on 15 December 2026, and the same margin (the 1.11.0 audit's NF-5, D-3644):
	 * held to its own measure, so three reads added under Redis are not hidden by the room the other cache needs.
	 */
	private const COLD_QUERIES = array(
		'cold'       => 32,
		'persistent' => 29,
	);

	/**
	 * The cold first placements measured, each after the caches are emptied.
	 */
	private const COLD_RUNS = 5;

	/**
	 * The placements timed: a drag of fifteen seconds, one each 150 ms beat. At 30 the p95 was the second slowest, and
	 * two hiccups on a shared runner carried it over a budget the median sat well inside (CI run 51047597755: p95
	 * 15.7 ms, median 6.3 ms; #395, D-4060). At 100 it is the sixth slowest. The budget is the same.
	 */
	private const PLACEMENTS = 100;

	public function test_a_placement_is_answered_inside_the_editors_beat(): void {
		$nonce = wp_create_nonce( GraphicAnswers::NONCE );
		// The first placement fills WordPress's and WooCommerce's caches, as the editor's upload has by then.
		$this->placed( array( 'at' => '0,0,215900,0' ), $nonce );
		$times   = array();
		$queries = array();
		for ( $step = 1; $step <= self::PLACEMENTS; ++$step ) {
			// A drag toward the tail with a slow turn: each placement differs, so nothing is answered from the last.
			[ $times[], $queries[] ] = $this->timed( sprintf( '%d,%d,%d,%d', 254 * $step, 2540 * $step, 215900 - 1270 * $step, $step % 360 ), $nonce );
		}
		$p95   = self::p95( $times );
		$limit = self::limit( self::BUDGET );
		self::say( sprintf( 'A placement, %d in a drag: p95 %.1f ms, median %.1f ms, at most %d queries', self::PLACEMENTS, $p95, self::median( $times ), max( $queries ) ) );
		self::assertLessThanOrEqual( self::QUERIES, max( $queries ), 'a placement\'s queries' );
		self::assertLessThanOrEqual( $limit, $p95, sprintf( 'the p95 %.1f ms is over the %.0f ms budget', $p95, $limit ) );
	}

	// The 1.10.0 audit's ALL-L-3 (D-3462): the warm cap above holds a drag's placements, each after one that filled the
	// caches. The first placement of a visit after the caches are emptied reads the kit, the deck and the graphic again,
	// and is held to a cap of its own, so a read added on the cold path is seen too. Its time is printed, not held: it is
	// paid once, not every 150 ms.
	public function test_the_first_placement_with_every_cache_empty_is_held_to_its_own_cap(): void {
		$nonce = wp_create_nonce( GraphicAnswers::NONCE );
		// A process's first placement pays what its first of anything pays once: the specs' first read, the session's
		// first row, WooCommerce's first-time reads, by what ran before it (28 to 30 under Redis, D-3745). It is asked
		// and not counted, so that what is held is a visit's first placement after the caches are emptied, the same in
		// any order of the tests.
		wp_cache_flush();
		$this->timed( '254,2540,215900,0', $nonce );
		$times   = array();
		$queries = array();
		for ( $run = 1; $run <= self::COLD_RUNS; ++$run ) {
			wp_cache_flush();
			[ $times[], $queries[] ] = $this->timed( sprintf( '%d,%d,%d,%d', 254 * $run, 2540 * $run, 215900 - 1270 * $run, $run ), $nonce );
		}
		$cache = wp_using_ext_object_cache() ? 'persistent' : 'cold';
		self::say( sprintf( 'The first placement with every cache empty, %d runs (%s object cache): median %.1f ms, slowest %.1f ms, at most %d queries', self::COLD_RUNS, 'persistent' === $cache ? 'a persistent' : 'no persistent', self::median( $times ), max( $times ), max( $queries ) ) );
		self::assertLessThanOrEqual( self::COLD_QUERIES[ $cache ], max( $queries ), 'the first placement\'s queries, with every cache empty' );
	}

	/**
	 * Send a placement, check it was kept as sent, and say how long it took and how many queries it asked.
	 *
	 * @param string $at    The placement.
	 * @param string $nonce The nonce.
	 * @return array{0: float, 1: int} The milliseconds and the queries.
	 */
	private function timed( string $at, string $nonce ): array {
		$before  = get_num_queries();
		$started = hrtime( true );
		$view    = $this->placed( array( 'at' => $at ), $nonce );
		$took    = ( hrtime( true ) - $started ) / 1e6;
		$asked   = get_num_queries() - $before;
		self::assertSame( $at, $view['at'], 'each placement kept as sent' );
		return array( $took, $asked );
	}

}
