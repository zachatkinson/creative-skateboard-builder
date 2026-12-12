<?php
/**
 * Whether the asker is staff who may see an order's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one rule for "staff may see this order's graphic" (the release audit's SEC-4, D-2832).
 *
 * @since 1.10.0
 */
interface GraphicStaff {

	/**
	 * Whether the asker may see the graphics of this order.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 */
	public function sees( int $order ): bool;
}
