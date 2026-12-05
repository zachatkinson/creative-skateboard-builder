<?php
/**
 * A part's builder settings, as its product stores them.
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
 * What the Part specs panel stores on a product or variation for the builder, read as stored, through WooCommerce's
 * CRUD: its layer image, its Offer in the builder box and its rank. The one reader of the three, which the panel
 * (`Admin\PartSpecs\HeldSettings`) and the adapters (`Adapter\PartMeta`) both ask; the domain decides what each value
 * means (`DrawnLayer`, `KeptOut`, `RankText`), which Support cannot reach (the 1.8.0 release audit's COH-11, D-2056).
 *
 * @since 1.8.0
 */
final class PartSettings {

	/**
	 * Its layer image's ID as stored, as a number.
	 *
	 * @since 1.8.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function layer( WC_Product $product ): int {
		return Cast::int( $product->get_meta( Options::META_LAYER, true ) );
	}

	/**
	 * Its Offer in the builder box as stored.
	 *
	 * @since 1.8.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function notOffered( WC_Product $product ): mixed {
		return $product->get_meta( Options::META_NOT_OFFERED, true );
	}

	/**
	 * Its rank as stored.
	 *
	 * @since 1.8.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function rank( WC_Product $product ): mixed {
		return $product->get_meta( Options::META_RANK, true );
	}
}
