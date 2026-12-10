<?php
/**
 * Port: the orders holding graphics that ended.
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
 * The orders that ended, cancelled, failed or refunded, with when each was last changed, which the daily run reads so
 * an order whose end never reached the plugin lets go of its graphic all the same (A4's audit, A-5, D-2690). The orders'
 * adapter answers it beside `GraphicOrders`, which 1.9.0 shipped and which gains no member (D-1351).
 *
 * @since 1.10.0
 */
interface GraphicOrderEnds {

	/**
	 * Of the orders asked for, those that ended, each with when it was last changed.
	 *
	 * @since 1.10.0
	 *
	 * @param list<int> $orders The orders' IDs.
	 * @return array<int, DateTimeImmutable>
	 */
	public function ended( array $orders ): array;
}
