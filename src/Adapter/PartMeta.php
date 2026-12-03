<?php
/**
 * A part's builder settings as its product stores them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KeptOut;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RankText;
use CreativeBranding\SkateboardBuilder\Domain\Picture\DrawnLayer;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the Part specs panel stores on a part's product for the builder, read through WooCommerce's CRUD for the
 * adapters that read parts: its layer image, its Offer in the builder box and its rank. Each reader finds a
 * variation's product its own way, one at a time or many at once, and passes it in; the domain decides what each
 * means (the 1.6.0 audit's S2-18, D-1631). It reads what `Support\LayerMeta`, `NotOffered` and `PartRank` read until
 * 1.7.0, which stay for 1.6.0's callers.
 *
 * @since 1.7.0
 */
final class PartMeta {

	/**
	 * A product's or variation's own layer image, or 0.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The part.
	 */
	public static function layer( WC_Product $product ): int {
		return DrawnLayer::own( self::stored( $product ) );
	}

	/**
	 * The layer image a part is drawn with: its own, else its variable product's, or 0.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product      $product The part.
	 * @param WC_Product|null $owner   A variation's product, or null for a product or a product not read.
	 */
	public static function drawn( WC_Product $product, ?WC_Product $owner ): int {
		return DrawnLayer::inUse( self::stored( $product ), null === $owner ? null : self::stored( $owner ) );
	}

	/**
	 * Whether a product's or variation's own box keeps it out of the builder.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function notOffered( WC_Product $product ): bool {
		return KeptOut::marked( $product->get_meta( Options::META_NOT_OFFERED, true ) );
	}

	/**
	 * Whether the shop keeps the part out: its own box or, for a variation, its product's.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product      $part  The part.
	 * @param WC_Product|null $owner A variation's product, or null for a product or a product not read.
	 */
	public static function keptOut( WC_Product $part, ?WC_Product $owner ): bool {
		return KeptOut::of( self::notOffered( $part ), null !== $owner && $owner !== $part && self::notOffered( $owner ) );
	}

	/**
	 * A part's rank: its own, else its variable product's, or null.
	 *
	 * @since 1.7.0
	 *
	 * @param WC_Product      $part  The part.
	 * @param WC_Product|null $owner A variation's product, or null for a product or a product not read.
	 */
	public static function rank( WC_Product $part, ?WC_Product $owner ): ?int {
		return RankText::inUse( RankText::read( $part->get_meta( Options::META_RANK, true ) ), null === $owner ? null : RankText::read( $owner->get_meta( Options::META_RANK, true ) ) );
	}

	/**
	 * The layer image's ID as stored, as a number.
	 *
	 * @param WC_Product $product The product or variation.
	 */
	private static function stored( WC_Product $product ): int {
		return Cast::int( $product->get_meta( Options::META_LAYER, true ) );
	}
}
