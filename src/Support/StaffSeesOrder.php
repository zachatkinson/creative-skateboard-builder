<?php
/**
 * Whether the user may see an order's graphics, asked with the order's own type.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WC_Abstract_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `StaffSeesGraphic::may()` asked with the order's own type, everywhere the plugin asks it: the boxes passed the type,
 * but the decisions and the graphics' route asked by the ID alone, as a `shop_order`, so for an order type whose edit
 * capability differs, the box could offer what the action then judged by another rule (the 1.11.0 audit's ALL-F-4,
 * D-3414). The assembly ticket asks it too (ALL-F-3). A class of its own, since `StaffSeesGraphic` is a shipped class
 * (D-1351).
 *
 * @since 1.11.0
 */
final class StaffSeesOrder {

	/**
	 * Whether the user may see this order's graphics.
	 *
	 * @since 1.11.0
	 *
	 * @param WC_Abstract_Order $order The order.
	 */
	public static function of( WC_Abstract_Order $order ): bool {
		return StaffSeesGraphic::may( $order->get_id(), $order->get_type() );
	}

	/**
	 * Whether the user may see the graphics of the order with this ID: none where there is no such order.
	 *
	 * @since 1.11.0
	 *
	 * @param int $order The order's ID.
	 */
	public static function byId( int $order ): bool {
		$found = $order > 0 ? wc_get_order( $order ) : false;
		return $found instanceof WC_Abstract_Order && self::of( $found );
	}
}
