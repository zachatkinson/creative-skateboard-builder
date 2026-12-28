<?php
/**
 * A part's Layer image, as every reader of it takes it.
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
 * The one rule the picture, the cards, the looks and the Layer image field read a layer image by: a part's own, else
 * a variation's parent's (D-282; the auditor's 1.0.0 minor 8). Each reader finds the parent its own way, one at a
 * time or many at once, and passes it in.
 *
 * @deprecated 1.7.0 Read through `Adapter\PartMeta` and `Domain\Picture\DrawnLayer` (the 1.6.0 audit's S2-18, D-1631). It stays,
 *             unchanged, while the previous release's container can build it: 1.9.0's `services.json` lists it,
 *             though no 1.9.0 code calls it (`PreviousContainerTest`, D-1631, D-1838), and it has no moved class whose
 *             members match to alias (D-2581). It goes in 1.15.0 if 1.14.0's list no longer names it (D-3686).
 */
final class LayerMeta {

	/**
	 * A product's or variation's own layer image, or 0.
	 *
	 * @since 1.0.0
	 * @api 1.13.0's container lists it (`services.json`, PreviousContainerTest, D-1271); 1.6.0's classes reached it (D-1631).
	 *
	 * @param WC_Product $product The part.
	 */
	public static function own( WC_Product $product ): int {
		return max( 0, Cast::int( $product->get_meta( Options::META_LAYER, true ) ) );
	}

	/**
	 * The layer image a part is drawn with: its own, else its parent's, or 0.
	 *
	 * @since 1.0.0
	 * @api 1.13.0's container lists it (`services.json`, PreviousContainerTest, D-1271); 1.6.0's classes reached it (D-1631).
	 *
	 * @param WC_Product      $product The part.
	 * @param WC_Product|null $owner   A variation's parent, or null for a product or a parent not read.
	 */
	public static function inUse( WC_Product $product, ?WC_Product $owner ): int {
		$own = self::own( $product );
		return $own > 0 || null === $owner ? $own : self::own( $owner );
	}
}
