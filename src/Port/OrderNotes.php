<?php
/**
 * An order's notes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A note added to an order, for staff or for the shopper too. Split from `GraphicReviews` (the release audit's COH-P
 * P-12, D-3021).
 *
 * @since 1.10.0
 */
interface OrderNotes {

	/**
	 * Add a note to the order: for staff, or for the shopper too.
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order    The order's ID.
	 * @param string $note     The note.
	 * @param bool   $customer Whether the shopper is told it.
	 */
	public function note( int $order, string $note, bool $customer ): void;
}
