<?php
/**
 * The order an order's screen hands over.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A box on an order's screen is given the order itself where orders have their own tables, and the post that holds
 * it where they are posts. The Build box and the graphic's review box each read it by a method of their own, the same
 * line twice (the 1.10.0 audit's ALL-F-9, D-2984).
 *
 * @since 1.10.0
 */
final class ScreenOrder {

	/**
	 * The order, or null where what the screen handed over is neither an order nor a post that holds one.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $subject The order, or its post.
	 */
	public static function of( mixed $subject ): ?WC_Order {
		$order = $subject instanceof WC_Order ? $subject : ( is_object( $subject ) && isset( $subject->ID ) ? wc_get_order( $subject->ID ) : false );
		return $order instanceof WC_Order ? $order : null;
	}
}
