<?php
/**
 * A length's pixels at a density.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Picture;

use function intdiv;

/**
 * A length's pixels at a density, rounded up, in whole numbers. `LayerImage` and `Renditions` each worked it out in
 * floats with `ceil()` (the 1.11.0 audit's ALL-B-11, D-3326), in a domain that otherwise keeps to whole numbers. A
 * class of its own, as both are 1.10.0's or older (D-1351).
 *
 * @since 1.11.0
 */
final class PixelsAt {

	/**
	 * The pixels a length takes at a density, rounded up.
	 *
	 * @since 1.11.0
	 *
	 * @param int $length Ten-thousandths of a millimetre, 0 or more.
	 * @param int $halves Half pixels to the millimetre, 1 or more.
	 */
	public static function of( int $length, int $halves ): int {
		return intdiv( $length * $halves + 19999, 20000 );
	}
}
