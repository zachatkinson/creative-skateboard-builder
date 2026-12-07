<?php
/**
 * A refused chart's problems, on the name and on the rows as the screen lists them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\SpecTables\Refusal;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\TypedRows;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureError;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Service\TableDraft;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): row 0's problems are the chart's, the name's on the name and too many rows first among the sizes';
 * each row's figure is refused by its label and what was typed in it.
 */
final class RefusalTest extends TestCase {

	private const TAKEN     = 'Another chart has this name. Give this one a name of its own.';
	private const MANY      = 'A chart holds 100 sizes at most. Clear some rows.';
	private const MALFORMED = 'Deck width: "8x" is not a measurement. Use a number, or a fraction such as 8 1/4.';
	private const DUPLICATE = 'This size is on a row above. Clear one of the two.';
	private const RANGE     = 'The narrowest deck is wider than the widest deck. Check the two figures on this row.';

	public function test_each_rows_problems_are_said_and_the_charts_go_on_row_0(): void {
		$refusal = self::refusal();
		self::assertSame( self::TAKEN, $refusal->first() );
		self::assertSame(
			array(
				0 => array( self::TAKEN, self::MANY ),
				1 => array( self::MALFORMED ),
				2 => array( self::DUPLICATE, self::RANGE ),
			),
			$refusal->problems()
		);
	}

	public function test_the_name_and_the_sizes_are_refused_apart_each_row_by_the_number_shown(): void {
		self::assertSame(
			array(
				'name'  => self::TAKEN,
				'sizes' => self::MANY . ' Row 1: ' . self::MALFORMED . ' Row 5: ' . self::DUPLICATE . ' Row 5: ' . self::RANGE,
			),
			self::refusal()->errors(
				array(
					1 => 1,
					2 => 5,
				)
			)->toArray()
		);
		self::assertSame(
			self::MANY . ' Row 1: ' . self::MALFORMED . ' Row 2: ' . self::DUPLICATE . ' Row 2: ' . self::RANGE,
			self::refusal()->errors( array() )->toArray()['sizes'] ?? null,
			'a row the screen did not list is named by its own number'
		);
	}

	public function test_a_chart_with_no_problem_refuses_nothing(): void {
		$refusal = new Refusal( 'Acme', array(), new TableDraft( 4, array() ) );
		self::assertSame( '', $refusal->first() );
		self::assertSame( array(), $refusal->problems() );
		self::assertSame( array(), $refusal->errors( array() )->toArray() );
	}

	public function test_a_name_alone_refused_says_nothing_of_the_sizes(): void {
		$refusal = new Refusal(
			'',
			array(),
			new TableDraft(
				0,
				array(
					array(
						'row'   => 0,
						'field' => 'name',
						'code'  => SpecTableEditor::NAME_MISSING,
					),
				)
			)
		);
		self::assertSame( array( 'name' => 'Type the maker\'s name.' ), $refusal->errors( array() )->toArray() );
	}

	public function test_the_charts_own_problems_are_found_after_a_rows(): void {
		$refusal = new Refusal(
			'Acme',
			array(),
			new TableDraft(
				4,
				array(
					array(
						'row'   => 1,
						'field' => 'size',
						'code'  => SpecTableEditor::SIZE_DUPLICATE,
					),
					array(
						'row'   => 0,
						'field' => 'name',
						'code'  => SpecTableEditor::NAME_TAKEN,
					),
				)
			)
		);
		self::assertSame(
			array(
				'name'  => self::TAKEN,
				'sizes' => 'Row 1: ' . self::DUPLICATE,
			),
			$refusal->errors( array() )->toArray()
		);
	}

	private static function refusal(): Refusal {
		$rows = TypedRows::sent(
			array(
				array(
					'size'  => '8',
					'specs' => array( 'deck_width' => '8x' ),
				),
				array(
					'size'  => '9',
					'specs' => array(
						'deck_min' => '9',
						'deck_max' => '8',
					),
				),
			)
		);
		return new Refusal(
			'Acme',
			$rows,
			new TableDraft(
				0,
				array(
					array(
						'row'   => 0,
						'field' => 'name',
						'code'  => SpecTableEditor::NAME_TAKEN,
					),
					array(
						'row'   => 0,
						'field' => 'size',
						'code'  => SpecTableEditor::TOO_MANY,
					),
					array(
						'row'   => 1,
						'field' => 'deck_width',
						'code'  => MeasureError::Malformed->value,
					),
					array(
						'row'   => 2,
						'field' => 'size',
						'code'  => SpecTableEditor::SIZE_DUPLICATE,
					),
					array(
						'row'   => 2,
						'field' => 'deck_min',
						'code'  => SpecTableEditor::RANGE,
					),
				)
			)
		);
	}
}
