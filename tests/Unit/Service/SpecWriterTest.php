<?php
/**
 * A part's specs, checked before they are stored.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecTables;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin, Part specs: each field takes the shop's decimal separator or a fraction; one that fails is not saved
 * and the rest is.
 */
final class SpecWriterTest extends TestCase {

	private InMemorySpecTables $tables;

	private SpecWriter $writer;

	private int $chart;

	protected function setUp(): void {
		$this->tables = new InMemorySpecTables();
		$this->writer = new SpecWriter( $this->tables );
		$this->chart  = $this->tables->create(
			'Independent',
			SpecTable::read(
				array(
					array(
						'size'  => '149',
						'specs' => array( 'axle_width' => '8.5' ),
					),
				)
			)
		);
	}

	/**
	 * A draft's problems, as key:code.
	 *
	 * @param list<array{key: string, code: string, text: string}> $problems The problems.
	 * @return list<string>
	 */
	private static function codes( array $problems ): array {
		return array_map( static fn( array $problem ): string => $problem['key'] . ':' . $problem['code'], $problems );
	}

	public function test_a_value_is_stored_as_the_index_writes_it_however_it_was_typed(): void {
		foreach ( array( array( '8.25', '.' ), array( '8,25', ',' ), array( '8.25', ',' ), array( '8 1/4', ',' ), array( ' 8.25 in ', '.' ), array( '209.55mm', '.' ) ) as [ $typed, $separator ] ) {
			$draft = $this->writer->draft( array( 'deck_width' => $typed ), array(), $separator );
			self::assertSame( array( 'deck_width' => '8.2500' ), $draft->fields, $typed );
			self::assertSame( array(), $draft->problems, $typed );
		}
	}

	public function test_every_kind_of_spec_is_read_as_its_kind(): void {
		$draft = $this->writer->draft(
			array(
				'truck_height'     => '55',
				'hole_pattern'     => 'New_School',
				'spacers_built_in' => 'Yes',
				'set_size'         => '8',
			),
			array()
		);
		self::assertSame(
			array(
				'hole_pattern'     => 'new_school',
				'truck_height'     => '55.0000',
				'spacers_built_in' => '1',
				'set_size'         => '8',
			),
			$draft->fields,
			'in the spec keys\' own order'
		);
		self::assertSame( array(), $draft->problems );
	}

	public function test_a_blank_value_is_removed_and_one_not_sent_is_left_as_it_is(): void {
		$draft = $this->writer->draft(
			array(
				'deck_width'  => '  ',
				'deck_length' => '32',
			),
			array(
				'deck_width' => '8.2500',
				'wheelbase'  => ' 14.2500 ',
				'max_wheel'  => '',
			)
		);
		self::assertSame(
			array(
				'deck_length' => '32.0000',
				'wheelbase'   => '14.2500',
			),
			$draft->fields
		);
		self::assertSame( array(), $draft->problems );
	}

	// The bushings' colour (D-2011) is read as each spec is: trimmed whether stored or typed, kept when not sent, removed
	// when sent blank, and refused, with what was typed, when it is no colour of its.
	public function test_the_bushings_colour_is_kept_removed_or_refused_as_a_specs_value_is(): void {
		self::assertSame( array( 'bushing_colour' => 'red' ), $this->writer->draft( array(), array( 'bushing_colour' => ' red ' ) )->fields, 'not sent: kept, trimmed' );
		$blank = $this->writer->draft( array( 'bushing_colour' => '  ' ), array( 'bushing_colour' => 'blue' ) );
		self::assertSame( array(), $blank->fields, 'sent blank: removed' );
		self::assertSame( array(), $blank->problems, 'and no problem' );
		$wrong = $this->writer->draft( array( 'bushing_colour' => ' teal ' ), array( 'bushing_colour' => 'green' ) );
		self::assertSame( array( 'bushing_colour' => 'green' ), $wrong->fields, 'refused: the stored colour kept' );
		self::assertSame( array( array( 'key' => 'bushing_colour', 'code' => 'spec_unknown_choice', 'text' => 'teal' ) ), $wrong->problems );
		$typed = $this->writer->draft( array( 'bushing_colour' => ' Red ' ), array( 'bushing_colour' => 'blue' ) );
		self::assertSame( array( 'bushing_colour' => 'red' ), $typed->fields, 'one of its colours, in any case: its value' );
		self::assertSame( array(), $typed->problems );
	}

	public function test_a_value_that_is_wrong_is_named_and_what_was_stored_is_kept(): void {
		$draft = $this->writer->draft(
			array(
				'deck_width'       => 'wide',
				'deck_length'      => '-32',
				'wheelbase'        => '14 1/0',
				'hole_pattern'     => 'square',
				'spacers_built_in' => 'maybe',
				'set_size'         => '0',
				'bolt_length'      => '1',
			),
			array(
				'deck_width'  => ' 8.2500 ',
				'wheelbase'   => ' ',
				'bolt_length' => '0.8750',
			)
		);
		self::assertSame(
			array(
				'deck_width:measure_malformed',
				'deck_length:measure_malformed',
				'wheelbase:measure_zero_denominator',
				'hole_pattern:spec_unknown_choice',
				'spacers_built_in:spec_wrong_kind',
				'set_size:spec_not_positive',
			),
			self::codes( $draft->problems )
		);
		self::assertSame( 'wide', $draft->problems[0]['text'], 'with what was typed' );
		self::assertSame(
			array(
				'deck_width'  => '8.2500',
				'bolt_length' => '1.0000',
			),
			$draft->fields,
			'the old width is kept, the new bolt length saved, and nothing blank is stored'
		);
	}

	// Claude in Cowork's review of milestone 3, minor 1: each figure was checked alone, and R1 then hid the truck
	// from every deck with nothing to say why.
	public function test_a_narrowest_deck_wider_than_the_widest_is_refused_and_both_are_kept_as_they_were(): void {
		$draft = $this->writer->draft(
			array(
				'deck_min'   => '8.6',
				'deck_max'   => '8.375',
				'axle_width' => '8.5',
			),
			array(
				'deck_min' => '8.0000',
				'deck_max' => '8.5000',
			)
		);
		self::assertSame( 'deck_range_reversed', SpecWriter::RANGE );
		self::assertSame(
			array(
				array(
					'key'  => 'deck_min',
					'code' => 'deck_range_reversed',
					'text' => "8.6000\t8.3750",
				),
			),
			$draft->problems
		);
		self::assertSame(
			array(
				'axle_width' => '8.5000',
				'deck_min'   => '8.0000',
				'deck_max'   => '8.5000',
			),
			$draft->fields,
			'the rest saves; the two are as they were'
		);

		// What goes back is what was stored, without the spaces round it.
		$draft = $this->writer->draft(
			array(
				'deck_min' => '9',
				'deck_max' => '8',
			),
			array(
				'deck_min' => ' 8.0000 ',
				'deck_max' => "8.5000\n",
			)
		);
		self::assertSame(
			array(
				'deck_min' => '8.0000',
				'deck_max' => '8.5000',
			),
			$draft->fields
		);

		// Issue #25: each end is compared as the number it starts with, whichever of the two is not all number.
		self::assertTrue( SpecWriter::reversed( '10 wide', '9' ) );
		self::assertTrue( SpecWriter::reversed( '10', '9 wide' ) );
		self::assertFalse( SpecWriter::reversed( '9', '10 wide' ) );

		// One sent against the other stored; with nothing stored, neither is kept.
		$draft = $this->writer->draft( array( 'deck_min' => '9' ), array( 'deck_max' => '8.5000' ) );
		self::assertSame( array( 'deck_min:deck_range_reversed' ), self::codes( $draft->problems ) );
		self::assertSame( array( 'deck_max' => '8.5000' ), $draft->fields );
		$draft = $this->writer->draft(
			array(
				'deck_min' => '9',
				'deck_max' => '8',
			),
			array()
		);
		self::assertSame( array( 'deck_min:deck_range_reversed' ), self::codes( $draft->problems ) );
		self::assertSame( array(), $draft->fields );
	}

	public function test_a_range_of_one_width_one_end_alone_and_a_ten_inch_deck_are_all_allowed(): void {
		foreach ( array( array( '8.5', '8.5' ), array( '8.5', '' ), array( '', '8.5' ), array( '9.75', '10' ), array( '8', '8.001' ) ) as [ $min, $max ] ) {
			$draft = $this->writer->draft(
				array(
					'deck_min' => $min,
					'deck_max' => $max,
				),
				array()
			);
			self::assertSame( array(), $draft->problems, $min . ' to ' . $max );
			self::assertCount( (int) ( '' !== $min ) + (int) ( '' !== $max ), $draft->fields );
		}
	}

	public function test_every_key_a_newer_version_stored_is_left(): void {
		$draft = $this->writer->draft(
			array(),
			array(
				'concave' => 'deep',
				'kicks'   => 'steep',
			)
		);
		self::assertSame(
			array(
				'concave' => 'deep',
				'kicks'   => 'steep',
			),
			$draft->fields
		);
	}

	public function test_a_key_this_version_does_not_know_is_not_taken_and_one_already_stored_is_left(): void {
		$draft = $this->writer->draft(
			array(
				'kingpin'    => 'inverted',
				'deck_width' => '8',
			),
			array(
				'concave' => ' deep ',
				'rocker'  => ' ',
			)
		);
		self::assertSame(
			array(
				'deck_width' => '8.0000',
				'concave'    => 'deep',
			),
			$draft->fields,
			'a newer version may have written it'
		);
		self::assertSame( array(), $draft->problems );
	}

	public function test_a_table_and_a_size_it_has_are_named(): void {
		$draft = $this->writer->draft(
			array(),
			array(),
			'.',
			array(
				'table' => $this->chart,
				'size'  => ' 149 ',
			)
		);
		self::assertSame( $this->chart, $draft->table );
		self::assertSame( '149', $draft->size );
		self::assertSame( array(), $draft->problems );
	}

	public function test_a_table_alone_a_size_alone_and_neither_are_all_allowed(): void {
		$now = array(
			'table' => $this->chart,
			'size'  => '149',
		);
		foreach ( array( array( $this->chart, '' ), array( 0, '149' ), array( 0, '' ), array( -3, '' ) ) as [ $table, $size ] ) {
			$draft = $this->writer->draft( array(), array(), '.', compact( 'table', 'size' ), $now );
			self::assertSame( array( $table, $size ), array( $draft->table, $draft->size ) );
			self::assertSame( array(), $draft->problems );
		}
	}

	public function test_a_name_that_leads_nowhere_is_refused_and_the_old_one_kept(): void {
		$now = array(
			'table' => $this->chart,
			'size'  => '149',
		);
		$cases = array(
			'table_missing' => array( $this->chart + 1, '149' ),
			'size_missing'  => array( $this->chart, '159' ),
			'size_long'     => array( 0, str_repeat( 'x', 41 ) ),
		);
		foreach ( $cases as $code => [ $table, $size ] ) {
			$draft = $this->writer->draft(
				array(),
				array(),
				'.',
				array(
					'table' => $table,
					'size'  => ' ' . $size . ' ',
				),
				$now
			);
			self::assertSame( array( 'spec_table:' . $code ), self::codes( $draft->problems ) );
			self::assertSame( $size, $draft->problems[0]['text'] );
			self::assertSame( array( $this->chart, '149' ), array( $draft->table, $draft->size ), $code );
		}
		$draft = $this->writer->draft( array(), array(), '.', array( 'table' => 0, 'size' => ' ' . str_repeat( 'x', 40 ) . ' ' ) );
		self::assertSame( array(), $draft->problems, 'forty characters is a size' );
	}

	public function test_the_table_and_size_not_sent_are_left_as_they_are(): void {
		$draft = $this->writer->draft(
			array(),
			array(),
			'.',
			null,
			array(
				'table' => 99,
				'size'  => 'gone',
			)
		);
		self::assertSame( array( 99, 'gone' ), array( $draft->table, $draft->size ), 'not checked: nothing was sent' );
		self::assertSame( array(), $draft->problems );
		$none = $this->writer->draft( array(), array() );
		self::assertSame( array( 0, '' ), array( $none->table, $none->size ) );
	}

	public function test_a_size_a_spreadsheet_rewrote_is_stored_under_the_charts_own_name(): void {
		$venture = $this->tables->create( 'Venture', SpecTable::read( array( array( 'size' => '5.0' ), array( 'size' => '5.2' ) ) ) );
		$draft   = $this->writer->draft( array(), array(), '.', array( 'table' => $venture, 'size' => '5' ) );
		self::assertSame( array(), $draft->problems );
		self::assertSame( $venture, $draft->table );
		self::assertSame( '5.0', $draft->size, 'the row\'s name, so the index finds it' );
		self::assertSame( '5.2', $this->writer->draft( array(), array(), '.', array( 'table' => $venture, 'size' => ' 5.20 ' ) )->size );
		self::assertSame( array( SpecWriter::TABLE . ':' . SpecWriter::SIZE_MISSING ), self::codes( $this->writer->draft( array(), array(), '.', array( 'table' => $venture, 'size' => '5.5' ) )->problems ) );
		// With no chart to look in, a variation's size is kept as it was typed.
		self::assertSame( '5', $this->writer->draft( array(), array(), '.', array( 'table' => 0, 'size' => '5' ) )->size );
	}
}
