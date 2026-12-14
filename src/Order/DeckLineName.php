<?php
/**
 * The deck's name on its order line.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What an order's note calls the deck a graphic is on: its line's name, as the order has it. The review's notes and
 * the print file's each looked it up by a line of their own (the 1.10.0 audit's COH-P's P-7, D-2985).
 *
 * @since 1.10.0
 */
final class DeckLineName {

	/**
	 * The name, or empty where the order or the line is gone.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public static function of( int $order, int $item ): string {
		$found = wc_get_order( $order );
		$line  = $found instanceof WC_Order ? $found->get_item( $item ) : false;
		return false === $line ? '' : $line->get_name();
	}
}
