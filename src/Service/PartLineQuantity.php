<?php
/**
 * How many of a part a build's cart line holds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's line holds what one build takes of it times the builds the kit's line holds: one home, which the cart's
 * attach and its lines' keeping ask (the whole service read's W1-8, D-3928). A class of its own, as `Build` is 0.5.0's
 * (D-1351).
 *
 * @since 1.13.0
 */
final class PartLineQuantity {

	/**
	 * The part line's quantity.
	 *
	 * @since 1.13.0
	 *
	 * @param Build  $build  The build.
	 * @param string $slot   One of the build's slots; a caller that may hold another asks `isset()` first.
	 * @param int    $builds How many of the build the kit's line holds.
	 */
	public static function of( Build $build, string $slot, int $builds ): int {
		return PartUnits::of( $build->quantities[ $slot ], $builds );
	}
}
