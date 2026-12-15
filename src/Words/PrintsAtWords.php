<?php
/**
 * What the review box says a line's graphic prints at.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sentence of the review box's line on its resolution: what it prints at once approved, what it would print at
 * while it waits, and none once refused, as nothing prints (#348, D-3256). `order-graphic.php` chose it itself; the
 * view gives it now (the 1.11.0 audit's ALL-D-7, D-3409).
 *
 * @since 1.11.0
 */
final class PrintsAtWords {

	/**
	 * The sentence, or empty for a refused graphic.
	 *
	 * @since 1.11.0
	 *
	 * @param bool $approved Whether staff approved it.
	 * @param bool $decided  Whether staff decided it, either way.
	 * @param int  $dpi      Its resolution at its printed size.
	 * @param bool $soft     From the 1.11.0 release audit's A-6 (D-3554), whether it is under the sharp
	 *                       line, which the shopper confirmed in the cart: staff are told so after the resolution (the
	 *                       pre-audit walkthrough's defect 12, D-3293), which the template added itself. False unless given.
	 */
	public static function of( bool $approved, bool $decided, int $dpi, bool $soft = false ): string {
		if ( $approved ) {
			/* translators: %s: the graphic's resolution at its printed size, such as 300. */
			$prints = sprintf( __( 'Prints at %s DPI at its placed size.', 'creative-skateboard-builder' ), number_format_i18n( $dpi ) );
		} else {
			/* translators: %s: the graphic's resolution at its printed size, such as 300. */
			$prints = $decided ? '' : sprintf( __( 'Would print at %s DPI at its placed size, once approved.', 'creative-skateboard-builder' ), number_format_i18n( $dpi ) );
		}
		if ( '' === $prints || ! $soft ) {
			return $prints;
		}
		return ListWords::sentences( $prints, __( 'The shopper confirmed it may print a little soft, and wants it printed as it is.', 'creative-skateboard-builder' ) );
	}
}
