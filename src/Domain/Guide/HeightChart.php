<?php
/**
 * The deck width chart by height.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Rounding;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;

/**
 * The deck width by the rider's height (#381, D-3886), after Skate Warehouse's deck buying guide, the one the width
 * guide's shoe sizes follow (D-241): 5′3″ and under, 7.75″ or smaller; 5′3″ to 5′8″, 7.75″ to 8″; 5′8″ to 6′, 8″ to
 * 8.25″; over 6′, 8.25″ and wider. Its first row starts at 7″, the narrowest deck the guide names. The guide has no
 * chart by age, so neither has the builder.
 *
 * @since 1.13.0
 */
final class HeightChart {

	/**
	 * Each row: the height it starts over and the one it goes to, in inches, and its narrowest and widest deck, in
	 * ten-thousandths of an inch; null where the chart's end has none.
	 */
	private const array ROWS = array(
		array( null, 63, 70000, 77500 ),
		array( 63, 68, 77500, 80000 ),
		array( 68, 72, 80000, 82500 ),
		array( 72, null, 82500, null ),
	);

	/**
	 * The chart's rows, shortest first.
	 *
	 * @since 1.13.0
	 *
	 * @return list<HeightRow>
	 */
	public static function rows(): array {
		return array_map(
			static fn( array $row ): HeightRow => new HeightRow( $row[0], $row[1], new Span( Measure::inches( $row[2] ), null === $row[3] ? null : Measure::inches( $row[3] ) ) ),
			self::ROWS
		);
	}

	/**
	 * A row by its place in the chart, or null past it.
	 *
	 * @since 1.13.0
	 *
	 * @param int $at The row's place, from 0.
	 */
	public static function row( int $at ): ?HeightRow {
		return self::rows()[ $at ] ?? null;
	}

	/**
	 * A height in inches as whole centimetres, the nearest: 72 in is 183 cm, as the guide writes it.
	 *
	 * @since 1.13.0
	 *
	 * @param int $inches The height, in inches.
	 */
	public static function centimetres( int $inches ): int {
		// The inch's length is `Unit`'s; a centimetre is 100,000 ten-thousandths of a millimetre.
		return Rounding::halfUp( Measure::inches( 10000 * $inches )->to( Unit::Millimetre )->tenThousandths, 100000 );
	}
}
