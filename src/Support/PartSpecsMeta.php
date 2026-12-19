<?php
/**
 * A part's own specs, as its product stores them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one reader of the specs a product or variation keeps on itself, through WooCommerce's CRUD, as written by
 * `SpecsMeta` and read into fields by `StoredSpecs::fields()`. Five classes each wrote the read (the 1.12.0 release
 * audit's DRY finding 6, D-3730). `PartSettings`, which holds the part's other meta, shipped in 1.8.0 and gains no
 * static member (D-1351).
 *
 * @since 1.12.0
 */
final class PartSpecsMeta {

	/**
	 * Its own specs as stored, for `StoredSpecs::fields()` to read.
	 *
	 * @since 1.12.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function stored( WC_Product $product ): mixed {
		return $product->get_meta( Options::META_SPECS, true );
	}
}
