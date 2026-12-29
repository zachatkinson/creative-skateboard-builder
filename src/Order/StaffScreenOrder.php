<?php
/**
 * The order an order screen's box is for, where its viewer may see it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Support\StaffSeesOrder;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order a box on the order's screen draws, read from what the screen passes (`ScreenOrder`), or none where there
 * is none or the person looking may not see it (`StaffSeesOrder`, SEC-4, D-2832). `BuildBox` and `GraphicReviewBox`
 * each paired the two, in adding their box and again in drawing it (the 1.14.0 whole read's SRV-61); a class of its
 * own, as both are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class StaffScreenOrder {

	/**
	 * The order, or null.
	 *
	 * @since 1.14.0
	 *
	 * @param mixed $subject The order, or its post.
	 */
	public static function of( mixed $subject ): ?WC_Order {
		$order = ScreenOrder::of( $subject );
		return null !== $order && StaffSeesOrder::of( $order ) ? $order : null;
	}
}
