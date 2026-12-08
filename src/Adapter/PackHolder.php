<?php
/**
 * Whose pack a part takes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A size takes its product's pack (#256, D-2171): the pack is stored on the product, and the sizes are drawn from it.
 * The 3D view's packs (`WpWheelPacks`) and the Catalogue check's (`WooWheelPacks`) each said whose pack a part takes,
 * one from the loaded product and one from its post; the check is to ask what the view draws, so both ask here (the
 * 1.9.0 release audit's COH-B5-6, D-2338). It reads the post alone, which the check primes for many parts in one
 * query.
 *
 * @since 1.9.0
 */
final class PackHolder {

	/**
	 * The product whose pack the part takes: its product for a size, else itself; null where there is no such post.
	 *
	 * @since 1.9.0
	 *
	 * @param int $part The part's product or variation ID.
	 */
	public static function of( int $part ): ?int {
		$type = get_post_type( $part );
		if ( false === $type ) {
			return null;
		}
		if ( 'product_variation' !== $type ) {
			return $part;
		}
		$parent = wp_get_post_parent_id( $part );
		return $parent > 0 ? $parent : $part;
	}
}
