<?php
/**
 * An email's thumbnail of a kit's line.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order_Item_Product;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An email's thumbnail of the kit's line: none where the kit has no photo of its own, since the build's picture
 * follows it, where WooCommerce would draw its placeholder, alt "Placeholder" (Cowork's review of 0.9.0, F4; the
 * second pass's ADMIN-1, D-1583).
 *
 * @since 1.7.0 From 1.0.0 to 1.6.0, in `Order\EmailHooks`.
 */
final class KitThumbnail {

	/**
	 * The thumbnail, or none for a kit with no photo.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $image The thumbnail's HTML.
	 * @param mixed $item  The order's line.
	 * @return mixed
	 */
	public static function of( mixed $image, mixed $item ): mixed {
		if ( ! $item instanceof WC_Order_Item_Product || Options::ROLE_KIT !== $item->get_meta( Options::ORDER_ROLE ) ) {
			return $image;
		}
		$kit = $item->get_product();
		return $kit instanceof WC_Product && $kit->get_image_id() > 0 ? $image : '';
	}
}
