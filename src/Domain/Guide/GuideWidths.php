<?php
/**
 * The deck buying guide's four width bands.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;

/**
 * Skate Warehouse's deck buying guide gives its shoe sizes (D-241) and its heights (D-3886) the same four bands of deck
 * width: 7″ to 7.75″, 7.75″ to 8″, 8″ to 8.25″, and 8.25″ and wider, its first from 7″, the narrowest deck it names.
 * The width guide's default shoe rows (`Front\WidthGuide::defaults()`, which a kit may change) and the chart by height
 * (`HeightChart`) each wrote them (the 1.14.0 whole read's FRT-209).
 *
 * @since 1.14.0
 */
final class GuideWidths {

	/**
	 * The bands, narrowest first.
	 *
	 * @since 1.14.0
	 *
	 * @return array{0: Span, 1: Span, 2: Span, 3: Span}
	 */
	public static function bands(): array {
		return array(
			new Span( Measure::inches( 70000 ), Measure::inches( 77500 ) ),
			new Span( Measure::inches( 77500 ), Measure::inches( 80000 ) ),
			new Span( Measure::inches( 80000 ), Measure::inches( 82500 ) ),
			new Span( Measure::inches( 82500 ), null ),
		);
	}
}
