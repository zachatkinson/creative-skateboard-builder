<?php
/**
 * The refund of an order's line, through WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What is left of one line refunded, and nothing else of the order: a refused graphic's deck (D-2206, D-2497). Split
 * from `GraphicReviews`, which keeps the lines' graphics and reviews (the release audit's COH-P P-12, D-3021).
 *
 * @since 1.10.0
 */
interface LineRefunds {

	/**
	 * Whether a refund of what is left of a line would be recorded but not sent: something is left to refund, and the
	 * payment's gateway can't send it, so staff pay it back (walkthrough D-7, D-2826). Asked before the refund.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function byHand( int $order, int $item ): bool;

	/**
	 * Refund what is left of a line, its total and its tax at each rate, and nothing else of the order: through the
	 * payment's gateway where it refunds, and by hand where it doesn't, with a note for staff saying so (D-2497).
	 * Whether WooCommerce made the refund.
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order  The order's ID.
	 * @param int    $item   The line's ID.
	 * @param string $reason Why, as the refund keeps it.
	 * @param string $byHand The note for staff where the gateway can't send it.
	 * @return string|null Null once refunded; else why not, as WooCommerce or the gateway said it, or empty (D-2693).
	 */
	public function refund( int $order, int $item, string $reason, string $byHand ): ?string;
}
