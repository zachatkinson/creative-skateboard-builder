<?php
/**
 * Whether the user is staff who may see an order's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one rule for "staff may see this order's graphic" (the release audit's SEC-4, D-2832), asked by the image's
 * route where it is read on an order's behalf, the order's boxes, the decisions and the print file's download: the
 * order type's own edit capability for this order, `edit_shop_order`, which WooCommerce asks before it shows the
 * order's screen (src/Internal/Admin/Orders/PageController.php:67 in WooCommerce 11.3.1) and a plugin that gives staff
 * some orders alone answers (D-2695).
 *
 * @since 1.10.0
 */
final class StaffSeesGraphic {

	/**
	 * Whether the user may see the graphics of this order.
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order The order's ID.
	 * @param string $type  The order's type.
	 */
	public static function may( int $order, string $type = 'shop_order' ): bool {
		if ( $order <= 0 ) {
			return false;
		}
		$object = get_post_type_object( $type );
		$cap    = null === $object ? 'edit_shop_order' : Cast::str( $object->cap->edit_post ?? null, 'edit_shop_order' );
		return current_user_can( $cap, $order ); // phpcs:ignore WordPress.WP.Capabilities.Undetermined -- The order type's own edit capability, as WooCommerce asks it (PageController.php:67).
	}
}
