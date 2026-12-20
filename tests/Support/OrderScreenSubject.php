<?php
/**
 * What the order's screen hands its boxes for the order, with HPOS on or off.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use Automattic\WooCommerce\Utilities\OrderUtil;
use WC_Order;
use WP_Post;

/**
 * For a test that runs `add_meta_boxes` or a box's callback as the order's screen does: the subject it passes.
 */
trait OrderScreenSubject {

	/**
	 * What the order's screen passes for the order: the order with HPOS on, its post with it off.
	 *
	 * @param WC_Order $order The order.
	 */
	private static function subject( WC_Order $order ): WC_Order|WP_Post {
		if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
			return $order;
		}
		$post = get_post( $order->get_id() );
		self::assertInstanceOf( WP_Post::class, $post );
		return $post;
	}
}
