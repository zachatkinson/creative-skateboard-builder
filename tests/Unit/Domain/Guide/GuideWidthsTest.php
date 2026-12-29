<?php
/**
 * GuideWidths.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Guide\GuideWidths;
use CreativeBranding\SkateboardBuilder\Domain\Guide\HeightChart;
use CreativeBranding\SkateboardBuilder\Domain\Guide\HeightRow;
use CreativeBranding\SkateboardBuilder\Domain\Guide\Span;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Unit;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's FRT-209: the guide's four width bands, which the width guide's shoe rows and the chart by
 * height each wrote, have one home. It covers the bands and that the chart by height takes them; the shoe rows are
 * WidthGuideTest's.
 */
#[CoversClass( GuideWidths::class )]
final class GuideWidthsTest extends TestCase {

	public function test_the_bands_are_the_guides_in_inches_each_from_where_the_last_ends(): void {
		$bands = array_map( static fn( Span $band ): array => array( $band->from->tenThousandths, $band->to?->tenThousandths, $band->from->unit, $band->to?->unit ), GuideWidths::bands() );
		self::assertSame(
			array(
				array( 70000, 77500, Unit::Inch, Unit::Inch ),
				array( 77500, 80000, Unit::Inch, Unit::Inch ),
				array( 80000, 82500, Unit::Inch, Unit::Inch ),
				array( 82500, null, Unit::Inch, null ),
			),
			$bands
		);
	}

	public function test_the_chart_by_height_takes_each_band_in_its_place(): void {
		self::assertEquals( GuideWidths::bands(), array_map( static fn( HeightRow $row ): Span => $row->widths, HeightChart::rows() ) );
	}
}
