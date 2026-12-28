<?php
/**
 * ChartField: the table's field is the chart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\PartSpecs;

use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\Chart;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\ChartField;
use CreativeBranding\SkateboardBuilder\Admin\PartSpecs\PanelFields;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-308.
 */
final class ChartFieldTest extends TestCase {

	public function test_the_table_is_shown_in_the_chart_and_every_other_key_in_its_own_field(): void {
		self::assertSame( Chart::KEY, ChartField::of( PanelFields::TABLE ) );
		self::assertSame( 'deck_width', ChartField::of( 'deck_width' ) );
	}

	public function test_the_mapping_is_said_once(): void {
		self::assertSame( array( 'Admin/PartSpecs/ChartField.php' ), SourceCode::matching( '/TABLE\s*===\s*\$\w+(\[[^\]]+\])?\s*\?\s*Chart::KEY/' ) );
	}
}
