<?php
/**
 * A span of deck widths, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A span of deck widths as the width guide's table and "Help me pick a width" both say it: "8″ to 8.25″", "8.25″ and
 * wider", or one alone (the 1.13.0 whole read's F5-1). A class of its own, as `Front\WidthGuide` shipped before it and
 * gains no static method (D-1351).
 *
 * @since 1.13.0
 */
final class SpanWords {

	/**
	 * The widths, in the shopper's units.
	 *
	 * @since 1.13.0
	 *
	 * @param Measure      $from The narrowest.
	 * @param Measure|null $to   The widest, or none for "and wider".
	 */
	public static function of( Measure $from, ?Measure $to ): string {
		if ( null === $to ) {
			/* translators: %s: a deck width, such as 8.25″. */
			return sprintf( __( '%s and wider', 'creative-skateboard-builder' ), MeasureWords::measure( $from ) );
		}
		return $from->equals( $to ) ? MeasureWords::measure( $from ) : RangeWords::of( MeasureWords::measure( $from ), MeasureWords::measure( $to ) );
	}
}
