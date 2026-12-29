<?php
/**
 * Whether a print file's graphic is drawn upright.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * Whether a graphic's turn leaves it upright: none, or whole turns. GD draws an upright graphic straight onto the sheet,
 * ImageMagick leaves it unturned, and `PrintMemory` sizes GD's memory for the same path, so all three read it here,
 * where each wrote `% 360` (the 1.14.0 audit's DOM-7). A class of its own, as a release adds no static method to a class
 * the previous one shipped (D-1351).
 *
 * @since 1.14.0
 */
final class Upright {

	/**
	 * Degrees in a whole turn.
	 */
	private const int TURN = 360;

	/**
	 * Whether the turn leaves the graphic upright.
	 *
	 * @since 1.14.0
	 *
	 * @param int $turn Degrees, clockwise.
	 */
	public static function is( int $turn ): bool {
		return 0 === $turn % self::TURN;
	}
}
