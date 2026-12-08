<?php
/**
 * Where the builder stops a shopper.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rule a step stops the shopper on (#100): a required slot with nothing counted. The server lands an address on
 * the first such step (`Builder`), and the step's Next is dimmed by it until a pick (`StepView`); each wrote the rule
 * (the 1.9.0 release audit's COH-B3-4, D-2344). A class of its own, as both shipped in 1.8.0 (D-1612).
 *
 * @since 1.9.0
 */
final class StepStop {

	/**
	 * Whether a step stops the shopper.
	 *
	 * @since 1.9.0
	 *
	 * @param bool $required Whether the step's slot is required.
	 * @param bool $counted  Whether the build counts a part in it.
	 */
	public static function stops( bool $required, bool $counted ): bool {
		return $required && ! $counted;
	}
}
