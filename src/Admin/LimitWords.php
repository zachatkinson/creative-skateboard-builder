<?php
/**
 * A field's least and greatest length, as the reader's words say them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use CreativeBranding\SkateboardBuilder\Words\MeasureWords;
use CreativeBranding\SkateboardBuilder\Words\RangeWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A field's limits said from the constants the domain holds them to, through the unit patterns and the range's
 * pattern, so a limit that moves moves its sentences, and "in" and "mm" are the reader's (the 1.13.0 release audit's
 * ADM-3, D-3895). A class of its own, as `Sentences` and the cards are 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class LimitWords {

	/**
	 * A length's range, such as "5″ to 12″" or "40 mm to 90 mm".
	 *
	 * @since 1.13.0
	 *
	 * @param int  $least The least, in ten-thousandths of its unit.
	 * @param int  $most  The greatest, in ten-thousandths of its unit.
	 * @param Unit $unit  Their unit.
	 */
	public static function range( int $least, int $most, Unit $unit ): string {
		return RangeWords::of( MeasureWords::measure( Measure::of( $least, $unit ) ), MeasureWords::measure( Measure::of( $most, $unit ) ) );
	}
}
