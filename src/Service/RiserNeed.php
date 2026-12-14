<?php
/**
 * Whether a build needs risers.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rule the risers step is shown by: while no part the build counts says its wheels need a riser, the risers are a
 * step only where the build holds some. The server leaves the step out by it (`Builder`), and No risers says by it
 * whether its answer moves the builder on (`StepView`, #228, D-2617). A class of its own, as `Builder` shipped in 1.9.0
 * (D-1351).
 *
 * @since 1.10.0
 */
final class RiserNeed {

	/**
	 * Whether a part the build counts says the wheels need a riser under its trucks.
	 *
	 * @since 1.10.0
	 *
	 * @param State $state The build's state.
	 */
	public static function of( State $state ): bool {
		foreach ( $state->steps as $step ) {
			foreach ( $step->counted()->findings ?? array() as $finding ) {
				if ( MessageCode::WheelNeedsRiser === $finding->code ) {
					return true;
				}
			}
		}
		return false;
	}
}
