<?php
/**
 * The Maker's charts screen's two forms: adding a chart, and one chart's name and sizes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\SpecTables\ChartForms;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\Refusal;
use CreativeBranding\SkateboardBuilder\Admin\SpecTables\TypedRows;
use CreativeBranding\SkateboardBuilder\Domain\Measure\MeasureError;
use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Service\TableDraft;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): the name is required and as long as a chart's may be, on the screen's own control; a refusal
 * keeps what was typed and says each problem on its field.
 */
final class ChartFormsTest extends TestCase {

	private const NAME = array(
		'id'    => 'name',
		'name'  => 'cbuild_name',
		'label' => 'Maker\'s name',
		'type'  => 'text',
		'value' => '',
		'rules' => array(
			'required'  => true,
			'maxLength' => SpecTableEditor::MAX_NAME,
		),
	);

	public function test_adding_asks_for_a_name_alone_and_a_refusal_keeps_it_and_says_why(): void {
		$form = ChartForms::adding( null );
		self::assertSame(
			array(
				'id'     => 'cbuild-chart-add',
				'fields' => array( self::NAME ),
				'cards'  => array(),
				'errors' => array(),
				'leave'  => true,
			),
			$form->toArray()
		);
		self::assertSame( 'cbuild-name', $form->control( 'name' ) );
		$refused = ChartForms::adding( self::refusal( array() ) )->toArray();
		self::assertSame( 'Acme', $refused['fields'][0]['value'] );
		self::assertSame( array( 'name' => 'Another chart has this name. Give this one a name of its own.' ), $refused['errors'] );
	}

	public function test_a_chart_shows_its_name_and_sizes_in_two_open_cards(): void {
		$form = ChartForms::chart( 'Acme', TypedRows::sent( array() ), null );
		$said = $form->toArray();
		self::assertSame( array_replace( self::NAME, array( 'value' => 'Acme' ) ), $said['fields'][0] );
		self::assertSame( 'cbuild-name', $form->control( 'name' ) );
		self::assertSame( 'sizes', $said['fields'][1]['id'] );
		self::assertSame(
			array(
				array(
					'id'          => 'chart',
					'label'       => 'Chart',
					'fields'      => array( 'name' ),
					'open'        => true,
					'collapsible' => false,
				),
				array(
					'id'          => 'sizes',
					'label'       => 'Sizes',
					'fields'      => array( 'sizes' ),
					'open'        => true,
					'collapsible' => false,
					'description' => 'A row a size, from the maker\'s chart. Leave a figure blank where the maker gives none.',
				),
			),
			$said['cards']
		);
		self::assertSame( array(), $said['errors'] );
	}

	public function test_a_refused_chart_says_each_problem_on_its_field_by_the_row_shown(): void {
		$rows = TypedRows::sent(
			array(
				array(
					'size'  => '',
					'specs' => array(),
				),
				array(
					'size'  => '8',
					'specs' => array( 'deck_width' => '8x' ),
				),
			)
		);
		$errors = ChartForms::chart(
			'Acme',
			$rows,
			self::refusal(
				array(
					array(
						'row'   => 2,
						'field' => 'deck_width',
						'code'  => MeasureError::Malformed->value,
					),
				),
				$rows
			)
		)->toArray()['errors'];
		self::assertSame(
			array(
				'name'  => 'Another chart has this name. Give this one a name of its own.',
				'sizes' => 'Row 1: Deck width: "8x" is not a measurement. Use a number, or a fraction such as 8 1/4.',
			),
			$errors,
			'the blank row is not shown, so the second row sent is the first one listed'
		);
	}

	/**
	 * @param list<array{row: int, field: string, code: string}> $more
	 * @param list<array{size: string, source: string, read_on: string, specs: array<string, string>}> $rows
	 */
	private static function refusal( array $more, array $rows = array() ): Refusal {
		$problems = array(
			array(
				'row'   => 0,
				'field' => 'name',
				'code'  => SpecTableEditor::NAME_TAKEN,
			),
			...$more,
		);
		return new Refusal( 'Acme', $rows, new TableDraft( 0, $problems ) );
	}
}
