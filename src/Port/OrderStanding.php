<?php
/**
 * Where one order stands: paid, or ended.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One order's standing, as WooCommerce has it, asked before a graphic on it is approved, refused or printed (D-2692).
 * Split from `GraphicReviews` (the release audit's COH-P P-12, D-3021). `GraphicOrderEnds` is the daily run's question
 * of many orders at once, with when each ended; this reads the one order a decision is about.
 *
 * @since 1.10.0
 */
interface OrderStanding {

	/**
	 * Whether the order is paid, as WooCommerce has it, so a refusal has something to refund (D-2692).
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 */
	public function paid( int $order ): bool;

	/**
	 * Whether the order ended, cancelled, failed or refunded, so nothing of it prints (D-2692).
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 */
	public function ended( int $order ): bool;
}
