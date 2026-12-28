<?php
/**
 * A part's own rank.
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
 * A part's own rank in its slot, its `_cbuild_rank` meta, as its Part specs panel writes it and the ranks read it
 * (#135, D-395).
 *
 * @since 1.3.0
 *
 * @deprecated 1.7.0 Read through `Adapter\PartMeta` and `Domain\Kit\RankText` (the 1.6.0 audit's S2-18, D-1631). It stays,
 *             unchanged, while the previous release's container can build it: 1.9.0's `services.json` lists it,
 *             though no 1.9.0 code calls it (`PreviousContainerTest`, D-1631, D-1838), and it has no moved class whose
 *             members match to alias (D-2581). It goes in 1.15.0 if 1.14.0's list no longer names it (D-3686).
 */
final class PartRank {

	/**
	 * The most a rank can be: nine digits.
	 *
	 * @since 1.3.0
	 */
	public const string PATTERN = '/\A(?:0|[1-9][0-9]{0,8})\z/';

	/**
	 * A product's or a variation's own rank, not its parent's, or null where it has none.
	 *
	 * @since 1.3.0
	 * @api 1.13.0's container lists it (`services.json`, PreviousContainerTest, D-1271); 1.6.0's classes reached it (D-1631).
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function own( WC_Product $product ): ?int {
		$rank = $product->get_meta( Options::META_RANK, true );
		return is_string( $rank ) && 1 === preg_match( self::PATTERN, $rank ) ? (int) $rank : null;
	}
}
