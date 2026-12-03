<?php
/**
 * A maker's chart as it was typed, read into rows and problems.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\SpecTableEditor;
use CreativeBranding\SkateboardBuilder\Service\TypedChart;
use PHPUnit\Framework\TestCase;

/**
 * M17's L2-23 (D-1186): what `SpecTableEditor::save()` read inside itself, a chart's rows as typed, is a class of its
 * own, and reads the same.
 */
final class TypedChartTest extends TestCase {

	public function test_a_chart_typed_is_read_into_its_rows_and_what_is_wrong_by_row_and_field(): void {
		$read = TypedChart::read(
			array(
				array(
					'size'    => ' 149 ',
					'source'  => 'Maker site',
					'read_on' => '2026-11-10',
					'specs'   => array(
						'axle_width' => '8.5000',
						'deck_min'   => '8 1/4',
						'nope'       => '1',
					),
				),
				array(
					'size'  => '',
					'specs' => array( 'axle_width' => '' ),
				),
				'not a row',
				array(
					'size'    => '149',
					'read_on' => '2026-02-30',
					'specs'   => array(
						'deck_min' => '9',
						'deck_max' => '8',
					),
				),
				array(
					'size'   => str_repeat( 's', 41 ),
					'source' => str_repeat( 'x', 201 ),
					'specs'  => array(
						'deck_min'   => 'wide',
						'deck_max'   => '7',
						'axle_width' => 'wide',
					),
				),
				array( 'source' => 'only a source' ),
			),
			','
		);
		self::assertSame(
			array(
				'size'    => '149',
				'specs'   => array(
					'axle_width' => '8.5000',
					'deck_min'   => '8.2500',
				),
				'source'  => 'Maker site',
				'read_on' => '2026-11-10',
			),
			$read->rows[0],
			'trimmed, each figure as the index writes it, and no key a spec does not name'
		);
		self::assertCount( 4, $read->rows, 'a row with nothing in it, or that is no array, is no row' );
		self::assertSame( 'wide', $read->rows[2]['specs']['axle_width'], 'a figure that does not read is kept as typed' );
		self::assertSame(
			array(
				array( 4, 'deck_min', SpecTableEditor::RANGE ),
				array( 4, 'size', SpecTableEditor::SIZE_DUPLICATE ),
				array( 4, 'read_on', SpecTableEditor::DATE_INVALID ),
				array( 5, 'axle_width', 'measure_malformed' ),
				array( 5, 'deck_min', 'measure_malformed' ),
				array( 5, 'size', SpecTableEditor::SIZE_LONG ),
				array( 5, 'source', SpecTableEditor::SOURCE_LONG ),
				array( 6, 'size', SpecTableEditor::SIZE_MISSING ),
			),
			array_map( static fn( array $problem ): array => array( $problem['row'], $problem['field'], $problem['code'] ), $read->problems ),
			'each by its place as typed; no range where an end did not read'
		);
	}

	public function test_a_chart_over_its_most_rows_is_refused_once_on_the_sizes(): void {
		$rows = array();
		for ( $size = 1; $size <= SpecTableEditor::MAX_ROWS + 1; $size++ ) {
			$rows[] = array( 'size' => (string) $size );
		}
		self::assertSame( array( array( 'row' => 0, 'field' => 'size', 'code' => SpecTableEditor::TOO_MANY ) ), TypedChart::read( $rows, '.' )->problems );
		self::assertSame( array(), TypedChart::read( array_slice( $rows, 1 ), '.' )->problems, 'its most is no problem' );
	}
}
