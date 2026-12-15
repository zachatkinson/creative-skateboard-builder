<?php
/**
 * Parts' meta and posts read together, where they are not read yet.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Support\Primed;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads parts' meta into the plugin's cache, and their posts, meta and terms into WordPress's where they are not there
 * yet: a few queries for them all, not two for each, before WooCommerce reads each product (D-308). The layer images
 * and the parts kept out each did this, and the layer images did it for the parts alone, so a size's product was read
 * on its own (the 1.9.0 release audit's COH-B5-10, D-2338).
 *
 * @since 1.9.0
 */
final class ColdParts {

	/**
	 * Read the parts.
	 *
	 * @since 1.9.0
	 *
	 * @param ProductMeta|null $meta The plugin's product meta, or null where it is not read.
	 * @param array<int>       $ids  Product or variation IDs.
	 */
	public static function prime( ?ProductMeta $meta, array $ids ): void {
		$meta?->prime( ...$ids );
		$cold = array_values( array_filter( array_unique( $ids ), static fn( int $id ): bool => false === wp_cache_get( $id, 'post_meta' ) ) );
		if ( count( $cold ) > 1 ) {
			Primed::posts( $cold, true, true );
		}
	}
}
