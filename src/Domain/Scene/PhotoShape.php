<?php
/**
 * The shapes a part's photo is read in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Scene;

use function abs;
use function count;
use function max;

/**
 * Whether a photo is square, and whether its sampled grid is: the tests `GridSplit`, `WheelFace` and `PartColour` make
 * before they read a photo, held to `PhotoThresholds` (D-2336). Written here once, so the readings agree on what a
 * square photo is (the 1.13.0 release audit's DOM-15, D-3878). A class of its own, as `PhotoThresholds` is 1.9.0's
 * (D-1351).
 *
 * @since 1.13.0
 */
final class PhotoShape {

	/**
	 * Whether a photo is square: its sides differ by no more than `PhotoThresholds::SHAPE_PERCENT` of the longer.
	 *
	 * @since 1.13.0
	 *
	 * @param int $width  The photo's width in pixels.
	 * @param int $height Its height.
	 */
	public static function square( int $width, int $height ): bool {
		return abs( $width - $height ) * 100 <= PhotoThresholds::SHAPE_PERCENT * max( $width, $height );
	}

	/**
	 * Whether a sampled grid is square: every row as long as the grid is tall.
	 *
	 * @since 1.13.0
	 *
	 * @param list<list<array{int, int, int, int}>> $grid The samples, row by row.
	 */
	public static function grid( array $grid ): bool {
		$side = count( $grid );
		foreach ( $grid as $row ) {
			if ( count( $row ) !== $side ) {
				return false;
			}
		}
		return true;
	}
}
