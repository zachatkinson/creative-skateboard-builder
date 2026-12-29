<?php
/**
 * How many of a part a line of builds holds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's units across a kit's line: what one build takes of it, times the builds. `PartLineQuantity` asks it of a
 * build in the cart, and `OrderReading` of the units an order's snapshot sold (the 1.14.0 whole read's SRV-26). A class
 * of its own, as `PartLineQuantity` is 1.13.0's and takes no new static method (D-1351).
 *
 * @since 1.14.0
 */
final class PartUnits {

	/**
	 * The units.
	 *
	 * @since 1.14.0
	 *
	 * @param int $each   What one build takes.
	 * @param int $builds How many builds the line holds.
	 */
	public static function of( int $each, int $builds ): int {
		return $each * $builds;
	}
}
