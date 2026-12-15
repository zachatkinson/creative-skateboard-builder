<?php
/**
 * The name of the field that asks the builder for a step.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The step a form or a link asks for, `cbuild[step]`: `BuildLink` reads it, and the step's view sends its name to the
 * builder's script, whose shelf and cards send it back (the 1.11.0 audit 2's N2-2, D-3661). `BuildLink` writes the
 * same key as `$query['step']`, which tools/api-surface.php reads as a public link parameter, and
 * `ConfirmationNamesTest` holds the two equal. A class of its own, as `BuildLink` and `LinkKeys` shipped before
 * 1.11.0 (D-1351).
 *
 * @since 1.11.0
 */
final class StepField {

	/**
	 * The step's key under `cbuild`.
	 *
	 * @since 1.11.0
	 */
	public const string KEY = 'step';

	/**
	 * The step's key as a form field's name.
	 *
	 * @since 1.11.0
	 */
	public static function name(): string {
		return LinkKeys::field( self::KEY );
	}
}
