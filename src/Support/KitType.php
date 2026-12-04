<?php
/**
 * Whether a product is a builder kit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WC_Product;
use WC_Product_Factory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one answer to "is this a kit?" (S4-12): a product, or a product's ID, of one of the types the plugin adds
 * (`Options::productTypes()`), so a second kit type is a kit everywhere at once.
 *
 * @since 1.7.0
 */
final class KitType {

	/**
	 * Whether a product, or the product an ID names, is a kit. An ID is a whole number its caller has read already
	 * (`Domain\Kit\PostId::of()`, which Support may not reach); anything else, or a product that is not there, is not a kit.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $product A product, or its ID.
	 */
	public static function is( mixed $product ): bool {
		if ( $product instanceof WC_Product ) {
			return in_array( $product->get_type(), Options::productTypes(), true );
		}
		return is_int( $product ) && $product > 0 && in_array( WC_Product_Factory::get_product_type( $product ), Options::productTypes(), true );
	}
}
