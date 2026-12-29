<?php
/**
 * The inch, written once.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Measure;

/**
 * An inch is 25.4 mm exactly: its one home in the domain. `Unit`'s base and `Graphic\ArtSize::INCH`, its
 * micrometres, are read from it (the 1.14.0 audit's TDOM-A2, D-3323). A class of its own, since a release adds no
 * constant to a class the previous release shipped (D-1351).
 *
 * @since 1.14.0
 */
final class Inch {

	/**
	 * A ten-thousandth of an inch in base steps, hundred-thousandths of a millimetre.
	 *
	 * @since 1.14.0
	 */
	public const int STEPS = 254;
}
