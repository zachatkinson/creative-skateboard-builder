<?php
/**
 * A placement's budget.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Benchmark;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\PlacementRoute;
use CreativeBranding\SkateboardBuilder\Rest\PrivateAnswers;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\RunnerSpeed;
use CreativeBranding\SkateboardBuilder\Tests\Support\BenchmarkReport;
use WP_REST_Request;
use WP_REST_Response;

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

	use PlacesGraphics;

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
	 * after a cache flush pays once, before the drag's `QUERIES` each. 30 measured on lane 3 on 14 December
	 * 2026, and a margin of two (the 1.10.0 audit's ALL-L-3, D-3462).
	 */
	private const COLD_QUERIES = 32;

	/**
	 * The cold first placements measured, each after the caches are emptied.
	 */
	private const COLD_RUNS = 5;

	/**
	 * The placements timed, as a drag of four and a half seconds sends.
	 */
	private const PLACEMENTS = 30;

	/** The visitor's session token. */
	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** Their graphic: an 8.5 by 32 in deck's art at 300 DPI, 2,550 by 9,600 pixels. */
	private const TOKEN = 'abababababababababababababababab';

	public function set_up(): void {
		parent::set_up();
		$this->service( PlacementRoute::class )->register();
		$this->service( PrivateAnswers::class )->register();
		$this->restRoutes();
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		wp_set_current_user( 0 );
		WC()->session->set( GraphicKeys::SESSION, self::VISITOR );
		WC()->session->set( GraphicKeys::PLACED, null );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
		$this->graphic( self::TOKEN, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
	}

	public function tear_down(): void {
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
		parent::tear_down();
	}

	public function test_a_placement_is_answered_inside_the_editors_beat(): void {
		$limit = RunnerSpeed::limit( self::BUDGET );
		$nonce = wp_create_nonce( GraphicAnswers::NONCE );
		// The first placement fills WordPress's and WooCommerce's caches, as the editor's upload has by then.
		$this->place( '0,0,215900,0', $nonce );
		$times   = array();
		$queries = array();
		for ( $step = 1; $step <= self::PLACEMENTS; ++$step ) {
			// A drag toward the tail with a slow turn: each placement differs, so nothing is answered from the last.
			[ $times[], $queries[] ] = $this->timed( sprintf( '%d,%d,%d,%d', 254 * $step, 2540 * $step, 215900 - 1270 * $step, $step % 360 ), $nonce );
		}
		sort( $times );
		$p95 = $times[ (int) ceil( 0.95 * self::PLACEMENTS ) - 1 ];
		self::say( RunnerSpeed::line( self::BUDGET ) );
		self::say( sprintf( 'A placement, %d in a drag: p95 %.1f ms, median %.1f ms, at most %d queries', self::PLACEMENTS, $p95, $times[ intdiv( self::PLACEMENTS, 2 ) ], max( $queries ) ) );
		self::assertLessThanOrEqual( self::QUERIES, max( $queries ), 'a placement\'s queries' );
		self::assertLessThanOrEqual( $limit, $p95, sprintf( 'the p95 %.1f ms is over the %.0f ms budget', $p95, $limit ) );
	}

	// The 1.10.0 audit's ALL-L-3 (D-3462): the warm cap above holds a drag's placements, each after one that filled the
	// caches. The first placement of a visit after the caches are emptied reads the kit, the deck and the graphic again,
	// and is held to a cap of its own, so a read added on the cold path is seen too. Its time is printed, not held: it is
	// paid once, not every 150 ms.
	public function test_the_first_placement_with_every_cache_empty_is_held_to_its_own_cap(): void {
		$nonce   = wp_create_nonce( GraphicAnswers::NONCE );
		$times   = array();
		$queries = array();
		for ( $run = 1; $run <= self::COLD_RUNS; ++$run ) {
			wp_cache_flush();
			[ $times[], $queries[] ] = $this->timed( sprintf( '%d,%d,%d,%d', 254 * $run, 2540 * $run, 215900 - 1270 * $run, $run ), $nonce );
		}
		sort( $times );
		self::say( sprintf( 'The first placement with every cache empty, %d runs: median %.1f ms, slowest %.1f ms, at most %d queries', self::COLD_RUNS, $times[ intdiv( self::COLD_RUNS, 2 ) ], max( $times ), max( $queries ) ) );
		self::assertLessThanOrEqual( self::COLD_QUERIES, max( $queries ), 'the first placement\'s queries, with every cache empty' );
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
		$view    = $this->place( $at, $nonce );
		$took    = ( hrtime( true ) - $started ) / 1e6;
		$asked   = get_num_queries() - $before;
		self::assertSame( $at, $view['at'], 'each placement kept as sent' );
		return array( $took, $asked );
	}

	/**
	 * Send a placement and read the editor's view.
	 *
	 * @param string $at    The placement.
	 * @param string $nonce The nonce.
	 * @return array<string, mixed>
	 */
	private function place( string $at, string $nonce ): array {
		$request = new WP_REST_Request( 'PUT', '/cbuild/v1/graphics/' . self::TOKEN . '/placement' );
		$request->set_param( 'kit', $this->kit );
		$request->set_param( 'deck', $this->parts['deck'] );
		$request->set_param( 'at', $at );
		$request->set_header( 'X-CBuild-Nonce', $nonce );
		$server   = rest_get_server();
		$response = apply_filters( 'rest_post_dispatch', rest_ensure_response( $server->dispatch( $request ) ), $server, $request );
		self::assertInstanceOf( WP_REST_Response::class, $response );
		self::assertSame( 200, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
		$view = $response->get_data();
		self::assertIsArray( $view );
		return $view;
	}
}
