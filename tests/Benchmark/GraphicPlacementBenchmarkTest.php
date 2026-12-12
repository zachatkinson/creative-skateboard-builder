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

	use PlacesGraphics;

	/**
	 * The p95 budget, in milliseconds: 4.1 ms measured on lane 2 on 9 December 2026, a little over twice that (D-2682).
	 */
	private const BUDGET = 10.0;

	/**
	 * The most queries a placement makes, as measured on 9 December 2026: the placements' count read and written (2),
	 * the kit's build worked out to check the deck is its deck step's (7, one part each, as `BuildState` reads a build's
	 * parts) and the visit's session written (1) (D-2682).
	 */
	private const QUERIES = 10;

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
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, to build the routes.
		do_action( 'rest_api_init', rest_get_server() );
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
			$at        = sprintf( '%d,%d,%d,%d', 254 * $step, 2540 * $step, 215900 - 1270 * $step, $step % 360 );
			$before    = get_num_queries();
			$started   = hrtime( true );
			$view      = $this->place( $at, $nonce );
			$times[]   = ( hrtime( true ) - $started ) / 1e6;
			$queries[] = get_num_queries() - $before;
			self::assertSame( $at, $view['at'], 'each placement kept as sent' );
		}
		sort( $times );
		$p95 = $times[ (int) ceil( 0.95 * self::PLACEMENTS ) - 1 ];
		self::say( RunnerSpeed::line( self::BUDGET ) );
		self::say( sprintf( 'A placement, %d in a drag: p95 %.1f ms, median %.1f ms, at most %d queries', self::PLACEMENTS, $p95, $times[ intdiv( self::PLACEMENTS, 2 ) ], max( $queries ) ) );
		self::assertLessThanOrEqual( self::QUERIES, max( $queries ), 'a placement\'s queries' );
		self::assertLessThanOrEqual( $limit, $p95, sprintf( 'the p95 %.1f ms is over the %.0f ms budget', $p95, $limit ) );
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

	/**
	 * Print a line of the run, for docs/BENCHMARK.md.
	 *
	 * @param string $line The line.
	 */
	private static function say( string $line ): void {
		fwrite( STDERR, "\n[benchmark] " . $line ); // phpcs:ignore
	}
}
