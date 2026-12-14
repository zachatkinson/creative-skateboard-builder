<?php
/**
 * An order line's stock put back.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A refused graphic's deck is never printed, so its blank goes back on the shelf (Cowork's 1.10.0 review, F2, #345,
 * D-3251).
 *
 * @since 1.11.0
 */
interface LineStock {

	/**
	 * Put back in stock what the order took for one line and has not given back, and nothing else of the order.
	 *
	 * @since 1.11.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function restock( int $order, int $item ): void;
}
