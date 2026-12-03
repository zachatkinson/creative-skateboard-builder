<?php
/**
 * The layer image a part is drawn with.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Picture;

use function max;

/**
 * The one rule the picture, the cards, the looks and the Layer image field read a layer image by: a part's own, else
 * a variation's parent's (D-282; the auditor's 1.0.0 minor 8). It was `Support\LayerMeta`'s until 1.7.0, beside the
 * product's reading (the 1.6.0 audit's S2-18, D-1631).
 *
 * @since 1.7.0
 */
final class DrawnLayer {

	/**
	 * A layer image's ID as stored: a positive number, or 0 for none.
	 *
	 * @since 1.7.0
	 *
	 * @param int $stored The number stored.
	 */
	public static function own( int $stored ): int {
		return max( 0, $stored );
	}

	/**
	 * The layer image a part is drawn with: its own, else its parent's, or 0.
	 *
	 * @since 1.7.0
	 *
	 * @param int      $own    The part's own, as stored.
	 * @param int|null $owner  A variation's parent's, as stored, or null for a product or a parent not read.
	 */
	public static function inUse( int $own, ?int $owner ): int {
		$own = self::own( $own );
		return $own > 0 || null === $owner ? $own : self::own( $owner );
	}
}
