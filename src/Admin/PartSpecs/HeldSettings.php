<?php
/**
 * A part's builder settings on the product WooCommerce hands the panel.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KeptOut;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RankText;
use CreativeBranding\SkateboardBuilder\Domain\Picture\DrawnLayer;
use CreativeBranding\SkateboardBuilder\Support\PartSettings;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the Part specs panel stores for the builder on the product or variation WooCommerce hands it, before
 * WooCommerce writes it: its own layer image, whether its own Offer in the builder box is unticked, and its own rank.
 * The domain decides what each stored value means (the 1.6.0 audit's S2-18, D-1631); the panel writes them on the
 * same product. Each is read as stored by `Support\PartSettings`, as the adapters' `PartMeta` reads it (COH-11, D-2056).
 *
 * @since 1.7.0
 */
final class HeldSettings {

	/**
	 * Its own layer image, or 0.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function layer( WC_Product $product ): int {
		return DrawnLayer::own( PartSettings::layer( $product ) );
	}

	/**
	 * Whether its own box keeps it out of the builder.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function notOffered( WC_Product $product ): bool {
		return KeptOut::marked( PartSettings::notOffered( $product ) );
	}

	/**
	 * Its own rank, or null.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function rank( WC_Product $product ): ?int {
		return RankText::read( PartSettings::rank( $product ) );
	}
}
