<?php
/**
 * ListViews: the Orders and Products lists' views and queries, hooked in wp-admin.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Overview;

use CreativeBranding\SkateboardBuilder\Admin\Overview\ListViews;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;
use CreativeBranding\SkateboardBuilder\Scope;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\MarkedOrders;
use CreativeBranding\SkateboardBuilder\Wiring\Hookables;
use PHPUnit\Framework\TestCase;

/**
 * #391 (D-4066, D-4070, D-4112) and the 1.14.0 audit's A-6 (D-4142).
 */
final class ListViewsTest extends TestCase {

	protected function setUp(): void {
		unset( $GLOBALS['cbuild_test_added_filters'] );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_added_filters'] );
	}

	public function test_the_orders_list_with_hpos_on_and_off_and_the_products_list_are_filtered_after_woocommerce(): void {
		$views = new ListViews( static fn(): MarkedOrders => new MarkedOrders(), fn(): ShopStanding => self::createStub( ShopStanding::class ) );
		$views->register();
		$added = array_map(
			static fn( array $hooked ): array => array_map( static fn( array $one ): array => array( is_array( $one[0] ) ? $one[0][1] : '', $one[1], $one[2] ), $hooked ),
			$GLOBALS['cbuild_test_added_filters'] ?? array()
		);
		self::assertSame(
			array(
				'views_woocommerce_page_wc-orders' => array( array( 'views', 20, 1 ) ),
				'views_admin_page_wc-orders'       => array( array( 'views', 20, 1 ) ),
				'views_edit-shop_order'            => array( array( 'views', 20, 1 ) ),
				'views_edit-product'               => array( array( 'decks', 20, 1 ) ),
				'woocommerce_shop_order_list_table_prepare_items_query_args' => array( array( 'orders', 20, 1 ) ),
				'request'                          => array( array( 'request', 20, 1 ) ),
			),
			$added
		);
	}

	public function test_the_lists_are_built_in_wp_admin_alone(): void {
		self::assertSame( array( Scope::Admin ), Hookables::of()[ ListViews::class ] ?? null );
	}
}
