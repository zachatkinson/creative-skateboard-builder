<?php
/**
 * An order's lines, as the order's builds are read from them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Service\OrderLine;
use CreativeBranding\SkateboardBuilder\Service\OrderReading;
use CreativeBranding\SkateboardBuilder\Support\KitType;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hands `Service\OrderReading` what an order's product lines say, as `LinesReader` reads them. A line's product is
 * asked its type only where the line has no build's keys, by `KitType::is()`, which loads the product (D-1663): that
 * is how a kit's line with no `_cbuild_id` is found (D-139). The orders list asks the kits' IDs instead, read once a
 * request (the 1.14.0 rotation read's ROT-S-2).
 *
 * @since 0.8.0
 */
final class OrderLines {

	/**
	 * An order's builds, read from its lines as they are now.
	 *
	 * @since 0.8.0
	 *
	 * @param WC_Order $order The order.
	 */
	public static function read( WC_Order $order ): OrderReading {
		return OrderReading::of( self::of( $order ) );
	}

	/**
	 * An order's product lines, in the order's order.
	 *
	 * @since 0.8.0
	 *
	 * @param WC_Order $order The order.
	 * @return list<OrderLine>
	 */
	public static function of( WC_Order $order ): array {
		return ( new LinesReader( KitType::is( ... ) ) )->of( $order );
	}
}
