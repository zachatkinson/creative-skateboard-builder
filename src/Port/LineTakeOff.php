<?php
/**
 * A refused deck taken off an order not paid.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing was taken for a deck refused on an order not paid, so the deck and its tax come off what the order asks
 * (Cowork's 1.12.0 review, #386, Zach's call of 20 December, D-3844).
 *
 * @since 1.12.0
 */
interface LineTakeOff {

	/**
	 * Take one line's price and its tax off the order, and work the order's total out again. The line stays, at
	 * nothing, with its graphic and its review.
	 *
	 * @since 1.12.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function takeOff( int $order, int $item ): void;
}
