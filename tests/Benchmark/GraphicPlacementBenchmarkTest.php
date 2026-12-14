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
	 * The placements timed, as a drag of four and a half seconds sends.
	 */
	private const PLACEMENTS = 30;

	public function test_a_placement_is_answered_inside_the_editors_beat(): void {
		$nonce = wp_create_nonce( GraphicAnswers::NONCE );
		// The first placement fills WordPress's and WooCommerce's caches, as the editor's upload has by then.
		$this->placed( array( 'at' => '0,0,215900,0' ), $nonce );
		$times   = array();
		$queries = array();
		for ( $step = 1; $step <= self::PLACEMENTS; ++$step ) {
			// A drag toward the tail with a slow turn: each placement differs, so nothing is answered from the last.
			$at        = sprintf( '%d,%d,%d,%d', 254 * $step, 2540 * $step, 215900 - 1270 * $step, $step % 360 );
			$before    = get_num_queries();
			$started   = hrtime( true );
			$view      = $this->placed( array( 'at' => $at ), $nonce );
			$times[]   = ( hrtime( true ) - $started ) / 1e6;
			$queries[] = get_num_queries() - $before;
			self::assertSame( $at, $view['at'], 'each placement kept as sent' );
		}
		$p95   = self::p95( $times );
		$limit = self::limit( self::BUDGET );
		self::say( sprintf( 'A placement, %d in a drag: p95 %.1f ms, median %.1f ms, at most %d queries', self::PLACEMENTS, $p95, self::median( $times ), max( $queries ) ) );
		self::assertLessThanOrEqual( self::QUERIES, max( $queries ), 'a placement\'s queries' );
		self::assertLessThanOrEqual( $limit, $p95, sprintf( 'the p95 %.1f ms is over the %.0f ms budget', $p95, $limit ) );
	}
}
