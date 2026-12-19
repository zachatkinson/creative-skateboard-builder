<?php
/**
 * A count of pixels and a size in them, as the page's language says them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Pixels follow a number, so the noun is a plural of it: a language whose plural depends on the number (Polish, Russian,
 * Arabic) writes it through `_n()`, which a sentence with "%s pixels" written in it cannot (the 1.12.0 release audit's
 * I18N-10, D-3742). The numbers are the language's own, as characters.
 *
 * @since 1.12.0
 */
final class PixelWords {

	/**
	 * A count of pixels, such as "1,200 pixels".
	 *
	 * @since 1.12.0
	 *
	 * @param int $count How many.
	 */
	public static function of( int $count ): string {
		/* translators: %s: a number of pixels. */
		return sprintf( _n( '%s pixel', '%s pixels', $count, 'creative-skateboard-builder' ), PlainNumber::of( $count ) );
	}

	/**
	 * An image's size, such as "2,700 by 9,900 pixels": the noun is the plural of the height, the number it follows.
	 *
	 * @since 1.12.0
	 *
	 * @param int $width  Its width in pixels.
	 * @param int $height Its height.
	 */
	public static function by( int $width, int $height ): string {
		/* translators: 1: an image's width in pixels, such as 2700. 2: its height, such as 9900. */
		return sprintf( _n( '%1$s by %2$s pixel', '%1$s by %2$s pixels', $height, 'creative-skateboard-builder' ), PlainNumber::of( $width ), PlainNumber::of( $height ) );
	}
}
