<?php
/**
 * Why a spec's value was refused, as one sentence.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureError;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecError;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Why a spec's value was refused, worded once for the import, WP-CLI, Part specs and Spec tables (the 1.6.0 audit's
 * S3-6, D-1167). Not on `Sentences`, which a request that began on 1.6.0 can hold without it (D-1351).
 *
 * @since 1.7.0
 */
final class SpecProblem {

	/**
	 * Why a spec's value was refused, as one sentence that names what was sent: the same on the import, in WP-CLI, on
	 * Part specs and on Spec tables, each of which puts its own field's name before it where it has one (the 1.6.0
	 * audit's S3-6, D-1167).
	 *
	 * @since 1.7.0
	 *
	 * @param string $code The domain's code: a `MeasureError` or a `SpecError`.
	 * @param string $text What was sent.
	 */
	public static function sentence( string $code, string $text ): string {
		return match ( $code ) {
			/* translators: %s: what was sent for a spec. */
			MeasureError::Malformed->value => sprintf( __( '"%s" is not a measurement. Use a number, or a fraction such as 8 1/4.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: what was sent for a spec. */
			MeasureError::ZeroDenominator->value => sprintf( __( '"%s" has a fraction that divides by zero. Use a number, or a fraction such as 8 1/4.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: what was sent for a spec. */
			MeasureError::Negative->value => sprintf( __( '"%s" is below zero. Use 0 or more.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: what was sent for a spec. */
			SpecError::NotPositive->value => sprintf( __( '"%s" must be more than 0. Use a number above 0.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: what was sent for a spec. */
			SpecError::TooMany->value => sprintf( __( '"%s" is too large a number. Use a smaller one.', 'creative-skateboard-builder' ), $text ),
			/* translators: %s: what was sent for a spec. */
			default => sprintf( __( '"%s" is not a value this field takes. Use one of the choices it offers.', 'creative-skateboard-builder' ), $text ),
		};
	}
}
