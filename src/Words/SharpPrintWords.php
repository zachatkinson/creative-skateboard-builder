<?php
/**
 * The least size for a sharp print, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the editor says before the upload (#378, D-3824): the least size for a sharp print that fills the deck. A class
 * of its own, as `GraphicWords` is 1.12.0's (D-1351; the M23 audit's F3, D-4012).
 *
 * @since 1.13.0
 */
final class SharpPrintWords {

	/**
	 * The sentence, with the size through `PixelWords`.
	 *
	 * @since 1.13.0
	 *
	 * @param int $width  The least width, in pixels.
	 * @param int $height The least height.
	 */
	public static function least( int $width, int $height ): string {
		return sprintf(
			/* translators: %s: an image's size, such as "1,650 by 6,400 pixels". */
			__( 'For a sharp print that fills this deck, use an image of at least %s.', 'creative-skateboard-builder' ),
			PixelWords::by( $width, $height )
		);
	}
}
