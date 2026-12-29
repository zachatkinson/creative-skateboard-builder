<?php
/**
 * A length on the print, in pixels.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * A length at a resolution, in pixels: the print file's sheet and the graphic's place in it (`PrintLayout`), and the
 * least size for a sharp print that fills a deck, which the editor names before the upload (#378, D-3824). One
 * conversion for both (the M23 audit's F3, D-4012). A class of its own, as `PrintLayout` and `PrintBand` are 1.12.0's
 * (D-1351).
 *
 * @since 1.13.0
 */
final class PrintPixels {

	/**
	 * What the least size for a sharp print is rounded up to, in pixels (#378).
	 *
	 * @since 1.13.0
	 */
	private const int ROUNDED = 50;

	/**
	 * A length at a resolution, in pixels, not rounded.
	 *
	 * @since 1.13.0
	 *
	 * @param int $micrometres The length, in micrometres times the scale.
	 * @param int $dpi         The pixels an inch.
	 * @param int $scale       What the length was multiplied by, to carry a bleed's thousandths of an inch whole.
	 */
	public static function exact( int $micrometres, int $dpi, int $scale = 1 ): float {
		return $micrometres * $dpi / ( ArtSize::INCH * $scale );
	}

	/**
	 * The least size for a sharp print that fills a deck: its cut line at the sharp line, `PrintBand::SHARP`, each side
	 * rounded up to `ROUNDED` pixels.
	 *
	 * @since 1.13.0
	 *
	 * @param int $width  The deck's width, in micrometres.
	 * @param int $length Its length.
	 * @return array{0: int, 1: int}
	 */
	public static function sharp( int $width, int $length ): array {
		return array( self::roundedUp( $width ), self::roundedUp( $length ) );
	}

	/**
	 * A length at the sharp line, rounded up to `ROUNDED` pixels.
	 *
	 * @param int $micrometres The length.
	 */
	private static function roundedUp( int $micrometres ): int {
		return (int) ( ceil( self::exact( $micrometres, PrintBand::SHARP ) / self::ROUNDED ) * self::ROUNDED );
	}
}
