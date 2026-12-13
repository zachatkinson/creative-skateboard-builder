<?php
/**
 * One product line of a WooCommerce order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one lookup of an order's line by both IDs, for the lines' reviews and their refunds (D-3021).
 *
 * @since 1.10.0
 */
final class WooOrderLine {

	/**
	 * An order's product line, or null where the order has no such line.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public static function of( int $order, int $item ): ?WC_Order_Item_Product {
		$found = wc_get_order( $order );
		$line  = $found instanceof WC_Order ? $found->get_item( $item ) : false;
		return $line instanceof WC_Order_Item_Product && $line->get_order_id() === $order ? $line : null;
	}
}
