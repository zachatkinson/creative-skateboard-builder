<?php
/**
 * A step's name, as the rail and Next say it (D-2783).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A step's name: Review for the review, else the step's label. The rail's title, its steps and Next each said it
 * themselves (D-2783).
 *
 * @since 1.10.0
 */
final class StepName {

	/**
	 * The step's name.
	 *
	 * @since 1.10.0
	 *
	 * @param string                   $slot  The step's slot, or the review.
	 * @param callable(string): string $label A slot's label.
	 */
	public static function of( string $slot, callable $label ): string {
		return State::REVIEW === $slot ? __( 'Review', 'creative-skateboard-builder' ) : $label( $slot );
	}
}
