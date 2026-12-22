<?php
/**
 * A colour as the scene writes it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Scene;

use function sprintf;

/**
 * A colour read from a photo as the scene writes it, `#rrggbb`: a wheel's tread (`WheelFace`) and a metal part's colour
 * (`PartColour`), written here once (the 1.13.0 release audit's DOM-15, D-3878).
 *
 * @since 1.13.0
 */
final class Hex {

	/**
	 * The colour's text.
	 *
	 * @since 1.13.0
	 *
	 * @param int $red   Its red, 0 to 255.
	 * @param int $green Its green.
	 * @param int $blue  Its blue.
	 */
	public static function of( int $red, int $green, int $blue ): string {
		return sprintf( '#%02x%02x%02x', $red, $green, $blue );
	}
}
