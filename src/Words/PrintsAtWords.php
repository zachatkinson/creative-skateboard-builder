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
	 */
	public static function of( bool $approved, bool $decided, int $dpi ): string {
		if ( $approved ) {
			/* translators: %s: the graphic's resolution at its printed size, such as 300. */
			return sprintf( __( 'Prints at %s DPI at its placed size.', 'creative-skateboard-builder' ), number_format_i18n( $dpi ) );
		}
		/* translators: %s: the graphic's resolution at its printed size, such as 300. */
		return $decided ? '' : sprintf( __( 'Would print at %s DPI at its placed size, once approved.', 'creative-skateboard-builder' ), number_format_i18n( $dpi ) );
	}
}
