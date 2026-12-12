<?php
/**
 * An order's notes, through WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\OrderNotes;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a note through the order's own `add_order_note()`, with HPOS on or off. Split from `WooGraphicReviews` (the
 * release audit's COH-P P-12, D-3021).
 *
 * @since 1.10.0
 */
final class WooOrderNotes implements OrderNotes {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order    The order's ID.
	 * @param string $note     The note.
	 * @param bool   $customer Whether the shopper is told it.
	 */
	public function note( int $order, string $note, bool $customer ): void {
		$found = wc_get_order( $order );
		if ( $found instanceof WC_Order ) {
			$found->add_order_note( $note, $customer ? 1 : 0 );
		}
	}
}
