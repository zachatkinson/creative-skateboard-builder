<?php
/**
 * A rectangle fitted into a box.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Picture;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Rounding;

use function max;
use function min;

/**
 * The one fit the picture makes: a rectangle of a shape fitted into a box, keeping its shape and centred by its
 * caller. The composed picture fits the board and each layer image with it, and the page's renditions fit an image
 * with it before keeping it no larger than it is (the 1.6.0 audit's S1-5).
 *
 * @since 1.7.0
 */
final class BoxFit {

	/**
	 * A rectangle of this shape fitted into a box, at least a pixel each way. A side of nought, which no image has but a
	 * stored size may say, reads as a pixel, as `Graphic\ArtSize` reads one, so the fit never divides by it (the 1.14.0
	 * audit's TDOM-F1).
	 *
	 * @since 1.7.0
	 *
	 * @param int $across The box's width.
	 * @param int $down   Its height.
	 * @param int $width  The rectangle's width; under 1 reads as 1.
	 * @param int $height Its height; under 1 reads as 1.
	 * @return array{int, int}
	 */
	public static function into( int $across, int $down, int $width, int $height ): array {
		$width  = max( 1, $width );
		$height = max( 1, $height );
		// Each side is the box's, or what the other side's fit makes it, whichever is less: one formula for a tall
		// rectangle and a wide one, and at least a pixel.
		return array(
			max( 1, min( $across, Rounding::halfUp( $width * $down, $height ) ) ),
			max( 1, min( $down, Rounding::halfUp( $height * $across, $width ) ) ),
		);
	}
}
