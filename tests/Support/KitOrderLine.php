<?php
/**
 * An order's kit line.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order;
use WC_Order_Item_Product;

/**
 * The kit's line of an order the test placed, by its role, for the tests that read what the build's line keeps.
 */
trait KitOrderLine {

	/**
	 * The order's kit's line.
	 *
	 * @param WC_Order $order The order.
	 */
	private static function orderKitLine( WC_Order $order ): WC_Order_Item_Product {
		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof WC_Order_Item_Product && Options::ROLE_KIT === $item->get_meta( Options::ORDER_ROLE ) ) {
				return $item;
			}
		}
		self::fail( 'No kit line on the order.' );
	}
}
