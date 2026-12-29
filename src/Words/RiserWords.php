<?php
/**
 * What a riser's card says of R3's finding.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A riser card's short label for R3's finding (W6 of the M24 walkthrough, D-4107). The wheels' own label names the
 * riser they need, which on a riser's card read as if it named a different riser: a riser too thin for the wheels says
 * so, and what they need. A class of its own, as a release adds no static method to a class the previous one shipped
 * (D-1351).
 *
 * @since 1.14.0
 */
final class RiserWords {

	/**
	 * The label, or empty for any finding but R3's riser one.
	 *
	 * @since 1.14.0
	 *
	 * @param Finding $finding The finding.
	 */
	public static function short( Finding $finding ): string {
		$riser = $finding->values['riser'] ?? null;
		if ( MessageCode::WheelNeedsRiser !== $finding->code || ! $riser instanceof Measure ) {
			return '';
		}
		/* translators: %s: the riser's thickness the wheels need, such as ¼″. */
		return sprintf( __( 'Too thin for your wheels, which need %s', 'creative-skateboard-builder' ), SpecMeasureWords::of( $riser, SpecKey::RiserThickness ) );
	}
}
