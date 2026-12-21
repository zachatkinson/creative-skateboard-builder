<?php
/**
 * HeightChart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Guide\HeightChart;
use CreativeBranding\SkateboardBuilder\Domain\Guide\HeightRow;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use PHPUnit\Framework\TestCase;

/**
 * #381 part 2 (D-3886): the deck width by the rider's height, after Skate Warehouse's deck buying guide, which the
 * width guide's shoe sizes follow: 5′3″ and under, 7.75″ or smaller (from 7″, the narrowest it names); 5′3″ to 5′8″,
 * 7.75″ to 8″; 5′8″ to 6′, 8″ to 8.25″; over 6′, 8.25″ and wider.
 */
final class HeightChartTest extends TestCase {

	public function test_the_rows_are_the_guides_heights_and_widths_in_order(): void {
		$rows = array_map(
			static fn( HeightRow $row ): array => array( $row->from, $row->to, $row->widths->from->tenThousandths, $row->widths->to?->tenThousandths ),
			HeightChart::rows()
		);
		self::assertSame(
			array(
				array( null, 63, 70000, 77500 ),
				array( 63, 68, 77500, 80000 ),
				array( 68, 72, 80000, 82500 ),
				array( 72, null, 82500, null ),
			),
			$rows
		);
	}

	public function test_each_rows_heights_are_in_centimetres_too_rounded(): void {
		self::assertSame( 160, HeightChart::centimetres( 63 ) );
		self::assertSame( 173, HeightChart::centimetres( 68 ) );
		self::assertSame( 183, HeightChart::centimetres( 72 ), 'as the guide writes it' );
		self::assertSame( 3, HeightChart::centimetres( 1 ), '2.54 rounds up' );
		self::assertSame( 8, HeightChart::centimetres( 3 ), '7.62 rounds up' );
		self::assertSame( 10, HeightChart::centimetres( 4 ), '10.16 rounds down' );
		self::assertSame( 64, HeightChart::centimetres( 25 ), '63.5 rounds up' );
		// Exact at any height, through `Measure` (the 1.13.0 release audit's DOM-7): 2,062.48 is a hundredth of a per cent from
		// the half, which a scale off by one part in 10,000 would cross.
		self::assertSame( 2062, HeightChart::centimetres( 812 ), '2,062.48 rounds down, exactly' );
	}

	public function test_a_row_is_found_by_its_place_and_none_past_the_chart(): void {
		self::assertSame( 68, HeightChart::row( 2 )?->from );
		self::assertSame( 63, HeightChart::row( 0 )?->to );
		self::assertNull( HeightChart::row( 4 ) );
		self::assertNull( HeightChart::row( -1 ) );
	}

	public function test_a_rows_widths_are_inches(): void {
		self::assertTrue( HeightChart::row( 3 )?->widths->from->equals( Measure::inches( 82500 ) ) );
	}
}
