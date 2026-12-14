<?php
/**
 * The Maker's charts screen's notices and refusals.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartWords;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureError;
use CreativeBranding\SkateboardBuilder\Service\ChartNotSaved;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): each notice and each problem the chart editor finds, in words, with the limits counted; a code it
 * doesn't know is said as it is.
 */
final class ChartWordsTest extends TestCase {

	public function test_each_notice_is_said_and_one_it_does_not_know_is_nothing(): void {
		self::assertSame( 'The chart was added. Give it a row for each size.', ChartWords::notice( 'added' ) );
		self::assertSame( 'The chart was saved. Every part is being read again, in the background.', ChartWords::notice( 'saved' ) );
		self::assertSame( 'The chart was deleted.', ChartWords::notice( 'deleted' ) );
		self::assertSame( 'That chart is no longer there.', ChartWords::notice( 'missing' ) );
		self::assertSame( '', ChartWords::notice( 'unheard_of' ) );
	}

	public function test_each_problem_is_said_with_its_limit_counted(): void {
		$said = array(
			SpecTableEditor::NAME_MISSING   => 'Type the maker\'s name.',
			SpecTableEditor::NAME_LONG      => 'The maker\'s name is too long. Use 190 characters or fewer.',
			SpecTableEditor::NAME_TAKEN     => 'Another chart has this name. Give this one a name of its own.',
			SpecTableEditor::TABLE_MISSING  => 'That chart is no longer there. Choose another from the list.',
			SpecTableEditor::SIZE_MISSING   => 'Type the size this row is for, or clear the row.',
			SpecTableEditor::SIZE_LONG      => 'The size is too long. Use 40 characters or fewer.',
			SpecTableEditor::SIZE_DUPLICATE => 'This size is on a row above. Clear one of the two.',
			SpecTableEditor::SOURCE_LONG    => 'The source is too long. Use 200 characters or fewer.',
			SpecTableEditor::DATE_INVALID   => 'The day it was read is not a date. Choose one, or clear it.',
			SpecTableEditor::TOO_MANY       => 'A chart holds 100 sizes at most. Clear some rows.',
			ChartNotSaved::CODE             => 'WordPress did not save the chart, and the rows are still here. Save them again, and if it happens again, look in WooCommerce > Status > Logs for why.',
		);
		foreach ( $said as $code => $words ) {
			self::assertSame( $words, ChartWords::problem( $code ), $code );
		}
		self::assertSame( 'unheard_of', ChartWords::problem( 'unheard_of' ) );
	}

	public function test_a_figure_is_refused_by_its_label_and_a_range_by_both_ends(): void {
		self::assertSame( 'Deck width: "8x" is not a measurement. Use a number, or a fraction such as 8 1/4.', ChartWords::figure( 'Deck width', '8x', MeasureError::Malformed->value ) );
		self::assertSame( 'The narrowest deck is wider than the widest deck. Check the two figures on this row.', ChartWords::figure( 'Narrowest deck', '9', SpecTableEditor::RANGE ) );
	}
}
