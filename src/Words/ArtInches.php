<?php
/**
 * A length on the deck's graphic, in inches as a skater reads them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A length of the graphic on a deck, in micrometres, said in inches with fractions: ⅛″, 1¼″. `GraphicWords` and
 * `PlaceWords` each wrote it (the 1.14.0 whole read's SRV-77); with `SpecMeasureWords` it is one of the two homes that
 * choose fractions (SRV-73). A class of its own, as `GraphicWords` is an earlier release's (D-1351).
 *
 * @since 1.14.0
 */
final class ArtInches {

	/**
	 * The length.
	 *
	 * @since 1.14.0
	 *
	 * @param int $micrometres The length.
	 */
	public static function of( int $micrometres ): string {
		return MeasureWords::measure( ArtSize::inches( $micrometres ), true );
	}
}
