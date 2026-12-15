<?php
/**
 * A part's photo, as the 3D view reads it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Primed;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's photo is its featured image, and a variation with none of its own has its product's, as
 * `WC_Product_Variation::get_image_id()` gives it and WooCommerce's templates show it: a truck sold by axle width, a
 * wheel by size, has its photo on the product, not on each size (M18's walkthrough, D-2060). The one place the 3D
 * view's readers find a part's photo: its colour (`WpPartColours`), a wheel's face (`WpWheelFaces`) and a pack's
 * wheels' kept faces (`WpWheelPacks`). It reads the post and its meta, not the WooCommerce product, so a part already
 * read asks no query, and the parts' photos are found together (`ofEach()`). So a filter a shop's code puts on
 * `WC_Product::get_image_id()` is not honoured here, where the cards and looks honour it: accepted for the query budget
 * `PartPhotoTest` holds (Zach, 8 Dec; COH-B5-5, D-2338).
 *
 * @since 1.8.0
 */
final class PartPhoto {

	/**
	 * The part's photo's attachment ID, its product's for a variation with none of its own, or 0 for none.
	 *
	 * @since 1.8.0
	 *
	 * @param int $part The part's product or variation ID.
	 */
	public static function of( int $part ): int {
		$own = (int) get_post_thumbnail_id( $part );
		if ( $own > 0 || 'product_variation' !== get_post_type( $part ) ) {
			return $own;
		}
		$product = (int) wp_get_post_parent_id( $part );
		return $product > 0 ? (int) get_post_thumbnail_id( $product ) : 0;
	}

	/**
	 * The parts' photos, in the order asked: the parts' posts and meta read in one query, and the products of those
	 * variations with no photo of their own in one more, none where they are read already.
	 *
	 * @since 1.8.0
	 *
	 * @param list<int> $parts The parts' product or variation IDs.
	 * @return list<int>
	 */
	public static function ofEach( array $parts ): array {
		Primed::posts( $parts, false, true );
		$products = array();
		foreach ( $parts as $part ) {
			$product = 'product_variation' === get_post_type( $part ) && 0 === (int) get_post_thumbnail_id( $part ) ? (int) wp_get_post_parent_id( $part ) : 0;
			if ( $product > 0 ) {
				$products[] = $product;
			}
		}
		Primed::posts( $products, false, true );
		return array_map( self::of( ... ), $parts );
	}
}
