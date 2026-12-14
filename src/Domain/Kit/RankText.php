<?php
/**
 * A part's rank as stored.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function is_string;
use function preg_match;

/**
 * A part's own rank in its slot, as its Part specs panel writes it and the ranks read it (#135, D-395): a whole
 * number from 0 to 999,999,999. A variation with none takes its product's. It was `Support\PartRank`'s until 1.7.0,
 * beside the product's reading (the 1.6.0 audit's S2-18, D-1631).
 *
 * @since 1.7.0
 */
final class RankText {

	/**
	 * The most a rank can be, which the Part specs panel's field and the admin kit's rule hold it to (the 1.10.0
	 * audit's ALL-I-4).
	 *
	 * @since 1.11.0
	 */
	public const int MOST = 999_999_999;

	/**
	 * The most a rank can be: nine digits, up to MOST.
	 *
	 * @since 1.7.0
	 */
	public const string PATTERN = '/\A(?:0|[1-9][0-9]{0,8})\z/';

	/**
	 * A rank as stored, or null where what is stored is none.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $stored What is stored.
	 */
	public static function read( mixed $stored ): ?int {
		return is_string( $stored ) && 1 === preg_match( self::PATTERN, $stored ) ? (int) $stored : null;
	}

	/**
	 * The rank a part has: its own, else its product's.
	 *
	 * @since 1.7.0
	 *
	 * @param int|null $own     The part's own, or null.
	 * @param int|null $product A variation's product's, or null for none or a product.
	 */
	public static function inUse( ?int $own, ?int $product ): ?int {
		return $own ?? $product;
	}
}
