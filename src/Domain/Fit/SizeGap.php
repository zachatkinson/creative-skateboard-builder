<?php
/**
 * How far a size is from the one wanted.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Fit;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;

use const PHP_INT_MAX;

/**
 * How far a part's size is from the size wanted, in ten-thousandths of the part's unit, for a rank that takes the
 * nearest; an unknown size, or none wanted, ranks last. `ClosestPart` and `SizePicker` read it here (the 1.13.0
 * release audit's DOM-2, D-3878). A class of its own, as both are 1.0.0's (D-1351).
 *
 * @since 1.13.0
 */
final class SizeGap {

	/**
	 * The gap, or `PHP_INT_MAX` where either size is unknown.
	 *
	 * @since 1.13.0
	 *
	 * @param Measure|null $has    The part's size.
	 * @param Measure|null $wanted The size wanted.
	 */
	public static function of( ?Measure $has, ?Measure $wanted ): int {
		return null === $has || null === $wanted ? PHP_INT_MAX : $has->gap( $wanted )->tenThousandths;
	}
}
