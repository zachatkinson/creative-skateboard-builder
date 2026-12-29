<?php
/**
 * An order line's stock put back, through WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\LineStock;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Through `wc_restock_refunded_items()` (includes/wc-order-functions.php:828 in WooCommerce 11.3.1), as a refund made on
 * the order screen with "Restock refunded items" ticked puts its lines back: the product's stock raised, the line's
 * `_reduced_stock` lowered so that taking the line off the order later adds none back, and WooCommerce's own note for
 * staff (D-3251). Only what the line's `_reduced_stock` says the order took, so a line restocked before, or never
 * taken from stock, is left as it is.
 *
 * @since 1.11.0
 */
final class WooLineStock implements LineStock {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.11.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function restock( int $order, int $item ): void {
		// The line found as the lines' reviews and refunds find it, by both IDs (the whole read's W3-3).
		$line  = WooOrderLine::of( $order, $item );
		$kept  = null === $line ? 0 : $line->get_meta( '_reduced_stock', true );
		$taken = Cast::int( $kept );
		$found = $taken > 0 ? wc_get_order( $order ) : false;
		if ( $found instanceof WC_Order ) {
			wc_restock_refunded_items( $found, array( $item => array( 'qty' => $taken ) ) );
		}
	}
}
