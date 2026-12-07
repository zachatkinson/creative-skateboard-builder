<?php
/**
 * The orders that hold shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether an order is still there and when it was completed, for the retention (spec: Your own graphic, Retention).
 *
 * @since 1.9.0
 */
interface GraphicOrders {

	/**
	 * Whether the order is there.
	 *
	 * @since 1.9.0
	 *
	 * @param int $order The order's ID.
	 */
	public function exists( int $order ): bool;

	/**
	 * When the order was completed, or null while it is not.
	 *
	 * @since 1.9.0
	 *
	 * @param int $order The order's ID.
	 */
	public function completedAt( int $order ): ?DateTimeImmutable;
}
