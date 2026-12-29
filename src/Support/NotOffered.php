<?php
/**
 * A part the shop keeps out of the builder.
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
 * The one rule every reader of "Not offered in the builder" takes it by (#116, D-351): a part is kept out where its own
 * box is ticked, or, for a variation, its product's. It reads what WooCommerce has already loaded of the product, so it
 * asks no query of its own where the caller primed the products' meta (`ProductMeta`), as WooKits and the check do.
 *
 * @deprecated 1.7.0 Read through `Adapter\PartMeta` and `Domain\Kit\KeptOut` (the 1.6.0 audit's S2-18, D-1631). It stays,
 *             unchanged, while the previous release's container can build it: 1.9.0's `services.json` lists it,
 *             though no 1.9.0 code calls it (`PreviousContainerTest`, D-1631, D-1838), and it has no moved class whose
 *             members match to alias (D-2581). It goes in 1.15.0 if 1.14.0's list no longer names it (D-3686).
 */
final class NotOffered {

	/**
	 * Whether a product's or a variation's own box is ticked.
	 *
	 * @since 1.2.0
	 * @api 1.13.0's container lists it (`services.json`, PreviousContainerTest, D-1271); 1.6.0's classes reached it (D-1631).
	 *
	 * @param WC_Product $product The product or the variation.
	 */
	public static function own( WC_Product $product ): bool {
		return 'yes' === $product->get_meta( Options::META_NOT_OFFERED, true );
	}

	/**
	 * Whether the shop keeps the part out: its own box, or its product's.
	 *
	 * @since 1.2.0
	 * @api 1.13.0's container lists it (`services.json`, PreviousContainerTest, D-1271); 1.6.0's classes reached it (D-1631).
	 *
	 * @param WC_Product      $part  The part.
	 * @param WC_Product|null $owner A variation's product, or null for a product or a parent not read.
	 */
	public static function keptOut( WC_Product $part, ?WC_Product $owner ): bool {
		return self::own( $part ) || ( null !== $owner && $owner !== $part && self::own( $owner ) );
	}
}
