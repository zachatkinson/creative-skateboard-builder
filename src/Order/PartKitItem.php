<?php
/**
 * A part's kit item on an order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kit's item of a part's item on an order, found one way for the coupon and the item's name (the 1.6.0 audit's
 * S4-18, D-1214). A class of its own, as 1.6.0's `OrderLines` has no such method (D-1351).
 *
 * @since 1.7.0
 */
final class PartKitItem {

	/**
	 * The kit's item of a part's item on an order: the one its `_cbuild_parent` names, or, where that item has gone or
	 * is another build's, the kit's item of the same build. None for an item that is not a part's. The coupon and the
	 * item's name find it this one way (the 1.6.0 audit's S4-18, D-1214).
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Order_Item_Product $item The order item.
	 */
	public static function of( WC_Order_Item_Product $item ): ?WC_Order_Item_Product {
		$order = Options::ROLE_PART === $item->get_meta( Options::ORDER_ROLE ) ? $item->get_order() : null;
		if ( ! $order instanceof WC_Order ) {
			return null;
		}
		$named = $order->get_item( Cast::int( $item->get_meta( Options::ORDER_PARENT ) ) );
		$build = $item->get_meta( Options::ORDER_BUILD );
		foreach ( array_merge( array( $named ), array_values( $order->get_items() ) ) as $other ) {
			if ( $other instanceof WC_Order_Item_Product && Options::ROLE_KIT === $other->get_meta( Options::ORDER_ROLE ) && $build === $other->get_meta( Options::ORDER_BUILD ) ) {
				return $other;
			}
		}
		return null;
	}
}
