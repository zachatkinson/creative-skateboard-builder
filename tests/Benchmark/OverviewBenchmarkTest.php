<?php
/**
 * WooCommerce > Builder > Overview on a catalogue of 2,000 parts, with HPOS on and off.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Benchmark;

use Automattic\WooCommerce\Utilities\OrderUtil;
use CreativeBranding\SkateboardBuilder\Admin\OverviewScreen;
use CreativeBranding\SkateboardBuilder\Port\GraphicsToApprove;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;
use CreativeBranding\SkateboardBuilder\Tests\Support\BenchmarkReport;
use CreativeBranding\SkateboardBuilder\Tests\Support\DeckOrder;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use WC_Order_Item_Product;

/**
 * The 1.14.0 audit's A-5 and S-4 (D-4146): BENCHMARK.md's v1.14.0 lead claims the Overview's counts in the 2,000-part
 * benchmark with HPOS on and off. The Overview is drawn cold, its object cache emptied, as a shop manager opens it, on
 * 2,000 parts of which 200 are decks that take a graphic, with one order whose graphic waits and then with 25, more
 * than the table's 20. HPOS is the run's (on by default); the second half turns it off for the request's reads and
 * places its own orders in the posts table, so both stores are measured in the one run CI already makes.
 */
final class OverviewBenchmarkTest extends IntegrationTestCase {

	use BenchmarkReport;

	/**
	 * The parts, and the decks among them that take a graphic.
	 */
	private const PARTS = 2000;
	private const DECKS = 200;

	/**
	 * The budget, in milliseconds, of one view drawn cold: a wp-admin page the shop opens now and then. Measured at a p95
	 * of 12 to 13 ms on lane 3, so about three times that, for a page whose queries are capped anyway.
	 */
	private const BUDGET = 40.0;

	/**
	 * Views measured at each shape.
	 */
	private const VIEWS = 10;

	/**
	 * The most queries a view asks, by store and by the orders that wait: each its measure on lane 3 and two, as D-3461
	 * holds the state route's. Measured at 40 and 38 with HPOS, 37 and 37 with the posts table, the same in two runs:
	 * the listed orders are read together, so 25 waiting ask no more than one.
	 */
	private const QUERIES = array(
		'hpos'  => array(
			1  => 42,
			25 => 40,
		),
		'posts' => array(
			1  => 39,
			25 => 39,
		),
	);

	public function set_up(): void {
		parent::set_up();
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
	}

	public function tear_down(): void {
		remove_all_filters( 'pre_option_woocommerce_custom_orders_table_enabled', 99 );
		parent::tear_down();
	}

	public function test_the_overview_on_2000_parts_with_hpos_on_and_off_is_inside_its_budget_and_caps(): void {
		$this->catalogue();
		$this->measured( 'hpos' );
		// HPOS off for the rest of the request: WooCommerce reads the option on each order store it loads.
		add_filter( 'pre_option_woocommerce_custom_orders_table_enabled', static fn(): string => 'no', 99 );
		wp_cache_flush();
		self::assertFalse( OrderUtil::custom_orders_table_usage_is_enabled(), 'the posts table read' );
		$this->measured( 'posts' );
	}

	/**
	 * The shop's parts, its decks that take a graphic and one kit.
	 */
	private function catalogue(): void {
		$ids = self::factory()->post->create_many(
			self::PARTS,
			array(
				'post_type'   => 'product',
				'post_status' => 'publish',
			)
		);
		// Simple products, as WooCommerce's own queries ask for a product type (wc_get_products()'s `type`).
		foreach ( $ids as $part ) {
			wp_set_object_terms( (int) $part, 'simple', 'product_type' );
		}
		foreach ( array_slice( $ids, 0, self::DECKS ) as $deck ) {
			update_post_meta( (int) $deck, GraphicKeys::DECK, TakesGraphic::YES );
		}
		KitFactory::kit( 'Complete' );
	}

	/**
	 * The Overview measured with one order waiting, then with 25, in the store WooCommerce reads now.
	 *
	 * @param 'hpos'|'posts' $store The store, as the caps name it.
	 */
	private function measured( string $store ): void {
		$this->placeWaiting( 1 );
		$this->views( $store, 1 );
		$this->placeWaiting( 24 );
		$this->views( $store, 25 );
	}

	/**
	 * Place orders whose deck line's graphic waits, paid, each marked as the checkout marks it.
	 *
	 * @param int $orders How many.
	 */
	private function placeWaiting( int $orders ): void {
		$deck = DeckOrder::deck();
		for ( $n = 0; $n < $orders; $n++ ) {
			$order = wc_create_order();
			$item  = (int) $order->add_product( $deck, 1 );
			$order->set_billing_email( 'shopper+' . $n . '@example.com' );
			$order->set_status( 'processing' );
			$order->save();
			$line = $order->get_item( $item );
			self::assertInstanceOf( WC_Order_Item_Product::class, $line );
			DeckOrder::carries( $line, str_repeat( 'a', 32 ), $deck->get_id() );
			$this->service( GraphicsToApprove::class )->mark( $order->get_id() );
			self::assertSame( OrderUtil::custom_orders_table_usage_is_enabled() ? 'shop_order_placehold' : 'shop_order', get_post_type( $order->get_id() ), 'placed in the store read' );
		}
	}

	/**
	 * Draw the Overview cold, timed and counted, and hold it to its budget and its cap.
	 *
	 * @param 'hpos'|'posts' $store   The store.
	 * @param 1|25           $waiting How many orders wait.
	 */
	private function views( string $store, int $waiting ): void {
		$screen = $this->service( OverviewScreen::class );
		self::assertSame( $waiting, $this->service( GraphicsToApprove::class )->count(), $store . ': the orders that wait' );
		// One view first, not measured, as My builds' benchmark takes it: the first after the orders were placed fills
		// WooCommerce's own transients, which a shop pays once, not on each view.
		ob_start();
		$screen->render();
		ob_end_clean();
		$times   = array();
		$queries = array();
		for ( $n = 0; $n < self::VIEWS; $n++ ) {
			wp_cache_flush();
			$this->service( Kits::class )->forget();
			$before = get_num_queries();
			$start  = hrtime( true );
			ob_start();
			$screen->render();
			$html      = (string) ob_get_clean();
			$times[]   = ( hrtime( true ) - $start ) / 1e6;
			$queries[] = get_num_queries() - $before;
			self::assertMatchesRegularExpression( '#data-tile="graphics">\s*<h2>[^<]+</h2>\s*<span class="cbuild-overview__figure">' . $waiting . '</span>#', $html, $store );
			self::assertMatchesRegularExpression( '#data-tile="decks">\s*<h2>[^<]+</h2>\s*<span class="cbuild-overview__figure">' . self::DECKS . '</span>#', $html, $store );
			self::assertSame( min( $waiting, OverviewScreen::SHOWN ), substr_count( $html, '<td>Deck to print</td>' ), $store . ': the table' );
		}
		$p95   = self::p95( $times );
		$limit = self::limit( self::BUDGET );
		self::say( sprintf( 'Overview, %d parts, %s, %d waiting: p95 %.0f ms, median %.0f ms, %d queries at most', self::PARTS, $store, $waiting, $p95, self::median( $times ), max( $queries ) ) );
		self::assertLessThan( $limit, $p95, sprintf( 'The Overview\'s p95 %.0f ms (%s, %d waiting) is over the %.0f ms budget', $p95, $store, $waiting, $limit ) );
		self::assertLessThanOrEqual( self::QUERIES[ $store ][ $waiting ], max( $queries ), sprintf( 'The Overview\'s queries (%s, %d waiting)', $store, $waiting ) );
	}
}
