<?php
/**
 * A refused deck taken off an order not paid, through WooCommerce's order and its line.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\LineTakeOff;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The line's subtotal and total set to nothing, then the order's taxes and totals worked out again by WooCommerce, as
 * an edit of the order screen does (#386, D-3844).
 *
 * @since 1.13.0
 */
final class WooLineTakeOff implements LineTakeOff {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.13.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function takeOff( int $order, int $item ): void {
		$found = wc_get_order( $order );
		$line  = WooOrderLine::of( $order, $item );
		if ( ! $found instanceof WC_Order || null === $line ) {
			return;
		}
		$line->set_subtotal( '0' );
		$line->set_total( '0' );
		$line->save();
		// WooCommerce works the line's tax out again from its total of nothing, with the rest of the order's.
		$found->calculate_totals( true );
	}
}
