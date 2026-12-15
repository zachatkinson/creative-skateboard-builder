<?php
/**
 * The products that own the Catalogue check's parts.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Support\Primed;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The product that owns a part, which is edited for it: the part itself, or a variation's product (the 1.6.0 audit's
 * S3-28, worked out once). prime() reads many parts and their products together first, so the check asks no query a
 * part (the M9 audit's minor 11, the 1.6.0 audit's S14-5).
 *
 * @since 1.7.0
 */
final class Owners {

	/**
	 * The product that owns a part: itself, or a variation's product.
	 *
	 * @since 1.7.0
	 *
	 * @param \WC_Product $product The part.
	 */
	public static function of( \WC_Product $product ): int {
		return 0 === $product->get_parent_id() ? $product->get_id() : $product->get_parent_id();
	}

	/**
	 * Read the parts, their terms and their meta, then their products', into WordPress's caches, which WooCommerce
	 * reads a product from.
	 *
	 * @since 1.7.0
	 *
	 * @param list<int> $ids The parts.
	 */
	public static function prime( array $ids ): void {
		$ids = array_values( array_unique( array_filter( $ids, static fn( int $id ): bool => $id > 0 ) ) );
		if ( array() === $ids ) {
			return;
		}
		Primed::posts( $ids, true, true );
		$parents = array();
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( $post instanceof \WP_Post && $post->post_parent > 0 ) {
				$parents[ $post->post_parent ] = $post->post_parent;
			}
		}
		Primed::posts( array_values( $parents ), true, true );
	}
}
