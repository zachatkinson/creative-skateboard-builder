<?php
/**
 * What around a product in its photo is not the product.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Scene;

use function max;
use function min;

/**
 * A product photo's ground: clear, or white (1.5.0's wheel faces, D-572). Shared by `WheelFace` and `PartColour`
 * (D-1953), so a photo's ground is the same to both.
 *
 * @since 1.8.0
 */
final class Ground {

	/**
	 * Whether a sample is the ground: under a tenth opaque, or white within 12 of grey.
	 *
	 * @since 1.8.0
	 *
	 * @param array{int, int, int, int} $pixel Red, green, blue and opacity, each 0 to 255.
	 */
	public static function is( array $pixel ): bool {
		[ $red, $green, $blue, $alpha ] = $pixel;
		return $alpha < 26 || ( min( $red, $green, $blue ) >= 232 && max( $red, $green, $blue ) - min( $red, $green, $blue ) <= 12 );
	}
}
