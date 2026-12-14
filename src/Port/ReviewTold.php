<?php
/**
 * Port: a decision on a shopper's graphic, said to staff and announced.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order's note for staff and the action the shopper's email is sent on were written by the order screen's
 * handler, so a decision taken any other way, through `Service\GraphicApproval` from another plugin, a command or a
 * route, told nobody (the release audit's P-9, D-2837). The approval says each decision it takes through this.
 *
 * @since 1.10.0
 */
interface ReviewTold {

	/**
	 * A line's graphic was approved for print.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The deck's line's ID.
	 */
	public function approved( int $order, int $item ): void;

	/**
	 * A line's graphic was refused.
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order    The order's ID.
	 * @param int    $item     The deck's line's ID.
	 * @param string $reason   The reason as kept.
	 * @param bool   $refunded Whether the line was refunded: not where the order wasn't paid (D-2692).
	 */
	public function refused( int $order, int $item, string $reason, bool $refunded ): void;
}
