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
 * Which orders are still there and when each was completed, for the retention (spec: Your own graphic, Retention).
 *
 * @since 1.9.0
 */
interface GraphicOrders {

	/**
	 * Of the orders asked for, those that are there, each with when it was completed, or null while it is not; one
	 * read for all of a page's graphics, not one an order (the release audit's COH-14, D-2289).
	 *
	 * @since 1.9.0
	 *
	 * @param list<int> $orders The orders' IDs.
	 * @return array<int, DateTimeImmutable|null>
	 */
	public function held( array $orders ): array;
}
