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
	 * Which of a grid's samples are the ground: under a tenth opaque, or white within 12 of grey; on a cut-out, the
	 * clear samples alone, so a pale part on nothing is not taken for its ground (#266, D-2195). The whole grid is read
	 * in one call, not a call a sample: Xdebug's path coverage keeps a record of each call's branches for the whole run,
	 * and looks every branch up in it, so a call a sample made the coverage run's time grow with the square of the
	 * samples read (D-2013).
	 *
	 * @since 1.8.0
	 *
	 * @param list<list<array{int, int, int, int}>> $grid The samples, row by row, each red, green, blue and opacity from 0
	 *                                                    to 255.
	 * @param bool                                  $cut  Whether the photo is a cut-out: from 1.9.0, its clear samples
	 *                                                    alone are its ground.
	 * @return list<list<bool>> Whether each sample is the ground, row by row.
	 */
	public static function of( array $grid, bool $cut = false ): array {
		$ground = array();
		foreach ( $grid as $row ) {
			$is = array();
			foreach ( $row as [ $red, $green, $blue, $alpha ] ) {
				$is[] = $alpha < PhotoThresholds::CLEAR || ( ! $cut && min( $red, $green, $blue ) >= 232 && max( $red, $green, $blue ) - min( $red, $green, $blue ) <= 12 );
			}
			$ground[] = $is;
		}
		return $ground;
	}
}
