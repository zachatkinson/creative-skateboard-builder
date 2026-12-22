<?php
/**
 * A spec's length as a person reads it, bolts and risers in fractions.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rule that bolts and risers are said in fractions, as skaters say them, and every other length in decimals (spec:
 * Numbers and units). D-1342 merged the shopper's pages' two copies into `SizeWords`; the assembly ticket's copy, in
 * `Order\WorkshopWords`, was left behind. Both ask here now (the 1.13.0 audit's W4-2, D-3915). A class of its own, as
 * neither `MeasureWords` nor `SpecKey` takes a new member (D-1351).
 *
 * @since 1.13.0
 */
final class SpecMeasureWords {

	/**
	 * A length of a spec: in fractions for bolts and risers, in decimals for any other spec or none.
	 *
	 * @since 1.13.0
	 *
	 * @param Measure      $measure The length.
	 * @param SpecKey|null $spec    The spec it measures, or null where the slot is sized by none.
	 */
	public static function of( Measure $measure, ?SpecKey $spec ): string {
		return MeasureWords::measure( $measure, SpecKey::RiserThickness === $spec || SpecKey::BoltLength === $spec );
	}
}
