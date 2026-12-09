<?php
/**
 * Where the shopper's graphic sits in the print file, in pixels.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * The print file is the deck's cut line and the bleed past it on every side, at the shop's resolution, nose up (spec:
 * Proof, rights, approval and the print file (A3); D-2207). The graphic is scaled to its placed width, turned
 * clockwise by its placed turn round its middle, and set with its middle where it was placed from the deck's middle;
 * what falls outside the file is cropped. A file, or a graphic resized, over `MOST` pixels is refused, as no host makes
 * it in memory (D-2688).
 *
 * @since 1.10.0
 */
final readonly class PrintLayout {

	/**
	 * The most pixels a print file may have: 120 megapixels, an 8.5 by 32 in deck and its bleed at 600 DPI with room.
	 *
	 * @since 1.10.0
	 */
	public const int MOST = 120000000;

	/**
	 * Micrometres in an inch.
	 */
	private const int INCH = 25400;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param int $width   The file's width in pixels, rail to rail.
	 * @param int $height  Its height, nose to tail.
	 * @param int $artWidth  The graphic's width in pixels, before it is turned.
	 * @param int $artHeight Its height.
	 * @param int $x       The graphic's middle across the file, in pixels from its left.
	 * @param int $y       Its middle down the file, from its top.
	 * @param int $turn    Its clockwise turn, in degrees.
	 * @param int $dpi     The file's pixels an inch.
	 */
	private function __construct( public int $width, public int $height, public int $artWidth, public int $artHeight, public int $x, public int $y, public int $turn, public int $dpi ) {}

	/**
	 * The layout of a deck's line's graphic, or null where the file, or the graphic resized, would be over `MOST` pixels.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicLine $line        The deck's line: its size and the placement.
	 * @param ArtSize     $art         The graphic's own pixels.
	 * @param int         $dpi         The file's pixels an inch.
	 * @param int         $thousandths The bleed past the cut line, in thousandths of an inch.
	 */
	public static function of( GraphicLine $line, ArtSize $art, int $dpi, int $thousandths ): ?self {
		$bleed  = 2 * $thousandths * self::INCH;
		$width  = self::pixels( 1000 * $line->width + $bleed, $dpi, 1000 );
		$height = self::pixels( 1000 * $line->length + $bleed, $dpi, 1000 );
		if ( $width * $height > self::MOST ) {
			return null;
		}
		$at         = $line->placement;
		$art_width  = \max( 1, self::pixels( $at->width, $dpi ) );
		$art_height = \max( 1, intdiv( 2 * $art_width * $art->height + $art->width, 2 * $art->width ) );
		// The graphic is resized whole before what falls outside is cropped, so it is held to the same pixels (A4's
		// audit, A-3, D-2688): one placed four decks wide is no file a host makes.
		if ( $art_width * $art_height > self::MOST ) {
			return null;
		}
		return new self(
			$width,
			$height,
			$art_width,
			$art_height,
			intdiv( $width, 2 ) + self::pixels( $at->x, $dpi ),
			intdiv( $height, 2 ) + self::pixels( $at->y, $dpi ),
			$at->turn,
			$dpi
		);
	}

	/**
	 * A length at a resolution, in whole pixels to the nearest, a half away from zero.
	 *
	 * @param int $micrometres The length, in micrometres times the scale.
	 * @param int $dpi         The pixels an inch.
	 * @param int $scale       What the length was multiplied by, to carry the bleed's thousandths of an inch whole.
	 */
	private static function pixels( int $micrometres, int $dpi, int $scale = 1 ): int {
		// round() takes a half away from zero. A quotient exactly a half is exact in a float, and one that is not is at
		// least a 25,400,000th from it, far past a float's error, so no length rounds the wrong way.
		return (int) round( $micrometres * $dpi / ( self::INCH * $scale ) );
	}
}
