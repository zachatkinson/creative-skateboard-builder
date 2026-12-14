<?php
/**
 * A maker's chart and its rows.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Spec;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TextLength;
use PHPUnit\Framework\TestCase;

/**
 * Whatever is stored reads as a table, and a table round-trips.
 */
final class SpecTableTest extends TestCase {

	private const INDY_149 = array(
		'size'    => '149',
		'specs'   => array( 'axle_width' => '8.5000', 'deck_min' => '8.3750', 'deck_max' => '8.6000' ),
		'source'  => 'Independent, https://independenttrucks.com/trucks',
		'read_on' => '2026-11-10',
	);

	public function test_a_row_reads_and_round_trips(): void {
		$row = TableRow::read( self::INDY_149 );
		self::assertNotNull( $row );
		self::assertSame( '149', $row->size );
		self::assertSame( array( 'axle_width' => '8.5000', 'deck_min' => '8.3750', 'deck_max' => '8.6000' ), $row->values );
		self::assertSame( 'Independent, https://independenttrucks.com/trucks', $row->source );
		self::assertSame( '2026-11-10', $row->readOn );
		self::assertSame( self::INDY_149, $row->toArray() );
	}

	public function test_a_row_needs_a_size_of_a_sensible_length(): void {
		self::assertNull( TableRow::read( 'a row' ) );
		self::assertNull( TableRow::read( new \ArrayObject( array( 'size' => '149' ) ) ), 'what answers like an array and is not one' );
		self::assertNull( TableRow::read( array() ) );
		self::assertNull( TableRow::read( array( 'size' => 149 ) ) );
		self::assertNull( TableRow::read( array( 'size' => '  ' ) ) );
		self::assertNull( TableRow::read( array( 'size' => str_repeat( 'x', 41 ) ) ) );
		self::assertSame( str_repeat( 'x', 40 ), TableRow::read( array( 'size' => str_repeat( 'x', 40 ) ) )?->size );
		self::assertSame( str_repeat( 'x', 40 ), TableRow::read( array( 'size' => ' ' . str_repeat( 'x', 40 ) . ' ' ) )?->size, 'measured without the spaces around it' );
		self::assertSame( '5.2', TableRow::read( array( 'size' => ' 5.2 ' ) )?->size );
	}

	public function test_a_row_with_a_size_alone_has_nothing_else(): void {
		$row = TableRow::read( array( 'size' => '143' ) );
		self::assertSame( array( 'size' => '143', 'specs' => array(), 'source' => '', 'read_on' => '' ), $row?->toArray() );
		self::assertSame( array(), TableRow::read( array( 'size' => '143', 'specs' => 'none' ) )?->values );
	}

	public function test_a_value_that_is_not_text_or_is_blank_is_left_out_and_the_rest_trimmed(): void {
		$row = TableRow::read(
			array(
				'size'  => '149',
				'specs' => array( 'axle_width' => ' 8.5000 ', 'deck_min' => '', 'deck_max' => '  ', 'max_wheel' => 56, 7 => '8.0000', 'from_a_newer_version' => 'kept' ),
			)
		);
		self::assertSame( array( 'axle_width' => '8.5000', 'from_a_newer_version' => 'kept' ), $row?->values );
	}

	public function test_a_source_too_long_or_a_day_that_is_not_one_reads_as_not_said(): void {
		$read = static fn( mixed $source, mixed $day ): array => array_slice( TableRow::read( array( 'size' => '1', 'source' => $source, 'read_on' => $day ) )?->toArray() ?? array(), 2 );
		self::assertSame( array( 'source' => 'Tactics', 'read_on' => '2026-11-10' ), $read( ' Tactics ', '2026-11-10' ) );
		self::assertSame( array( 'source' => str_repeat( 's', 200 ), 'read_on' => '' ), $read( ' ' . str_repeat( 's', 200 ) . ' ', '10 Nov 2026' ) );
		self::assertSame( array( 'source' => '', 'read_on' => '' ), $read( str_repeat( 's', 201 ), 20261110 ) );
		self::assertSame( array( 'source' => '', 'read_on' => '' ), $read( array( 'Tactics' ), "2026-11-10\n" ) );
		self::assertSame( '', $read( '', 'on 2026-11-10' )['read_on'] );
		self::assertSame( '', $read( '', '2026-11-10 late' )['read_on'] );
		self::assertSame( '', $read( '', '2026-11-1' )['read_on'] );
		self::assertSame( '', $read( '', '26-11-10' )['read_on'] );
		// ALL-B-8 (D-2984): the shape alone let a day no calendar has through.
		foreach ( array( '2026-99-99', '2026-02-30', '2026-13-01', '2026-00-10', '2026-04-31', '2025-02-29', '0000-00-00' ) as $never ) {
			self::assertSame( '', $read( '', $never )['read_on'], $never );
		}
		self::assertSame( '2024-02-29', $read( '', '2024-02-29' )['read_on'], 'a leap day' );
		self::assertSame( '2026-12-31', $read( '', '2026-12-31' )['read_on'] );
		self::assertSame( '', $read( '', '2026-1-10' )['read_on'] );
	}

	public function test_a_table_reads_its_rows_in_order_and_round_trips(): void {
		$stored = array( self::INDY_149, array( 'size' => '159', 'specs' => array( 'axle_width' => '8.7500' ), 'source' => '', 'read_on' => '' ) );
		$table  = SpecTable::read( $stored );
		self::assertSame( array( '149', '159' ), array_map( static fn( TableRow $row ): string => $row->size, $table->rows ) );
		self::assertSame( $stored, $table->toArray() );
		self::assertSame( '8.7500', $table->row( '159' )?->values['axle_width'] );
		self::assertSame( '149', $table->row( ' 149 ' )?->size );
		self::assertNull( $table->row( '169' ) );
		self::assertNull( $table->row( '' ) );
	}

	public function test_a_size_a_spreadsheet_wrote_as_a_number_finds_the_one_row_that_is_that_number(): void {
		$sizes = static fn( string ...$names ): SpecTable => SpecTable::read( array_map( static fn( string $name ): array => array( 'size' => $name ), $names ) );
		$table = $sizes( '5.2', '5.0', '5.80', '147', 'Hi 5.0', '08', '5.0 Hi' );
		// A spreadsheet opens 5.0 as the number 5, and saves it so.
		self::assertSame( '5.0', $table->named( '5' )?->size );
		self::assertSame( '5.0', $table->named( '5.0' )?->size );
		self::assertSame( '5.0', $table->named( ' 5.00 ' )?->size );
		self::assertSame( '5.0', $table->named( '05' )?->size );
		self::assertSame( '5.80', $table->named( '5.8' )?->size );
		self::assertSame( '147', $table->named( '147.0' )?->size );
		self::assertSame( '08', $table->named( '8' )?->size );
		self::assertSame( 'Hi 5.0', $table->named( 'Hi 5.0' )?->size, 'a name is its own' );
		self::assertNull( $table->named( 'Hi 5' ), 'only a size that is a number and nothing else' );
		self::assertNull( $table->named( '5 Hi' ) );
		self::assertNull( $table->named( '5.' ) );
		self::assertNull( $table->named( '-5' ) );
		self::assertNull( $table->named( '50' ) );
		self::assertNull( $table->named( '0.5' ) );
		self::assertNull( $table->named( '5.02' ) );
		self::assertNull( $table->named( '' ) );
		// Two rows that are the same number: neither is guessed at, and each still answers to its own name.
		$twice = $sizes( '5.0', '5.00' );
		self::assertNull( $twice->named( '5' ) );
		self::assertSame( '5.00', $twice->named( '5.00' )?->size );
		self::assertNull( $sizes( 'Hi', 'Lo' )->named( '5' ) );
	}

	public function test_whatever_is_stored_reads_as_a_table(): void {
		self::assertSame( array(), SpecTable::read( null )->rows );
		self::assertSame( array(), SpecTable::read( 'rows' )->rows );
		self::assertSame( array(), SpecTable::read( array() )->toArray() );
		$table = SpecTable::read(
			array(
				'not a row',
				array( 'size' => '149', 'specs' => array( 'axle_width' => '8.5000' ) ),
				array( 'specs' => array( 'axle_width' => '9.0000' ) ),
				array( 'size' => '149', 'specs' => array( 'axle_width' => '1.0000' ) ),
				array( 'size' => '159' ),
			)
		);
		self::assertCount( 2, $table->rows );
		self::assertSame( '8.5000', $table->row( '149' )?->values['axle_width'], 'of two rows with one size the first is kept' );
		self::assertNotNull( $table->row( '159' ) );
	}

	// The 1.11.0 audit's ALL-B-6 (D-3324): a plain number ends at the end of the text, not before a last line break.
	public function test_a_size_with_a_line_break_after_it_is_no_plain_number(): void {
		$number = new \ReflectionMethod( SpecTable::class, 'number' );
		self::assertSame( '8.25', $number->invoke( null, '8.25' ) );
		self::assertNull( $number->invoke( null, "8.25\n" ) );
	}

	// The 1.11.0 audit's ALL-B-5 (D-3327): a size and a source are held to characters, as the form's maxLength and the
	// copy count them, not to bytes, so a size in Cyrillic or Japanese the form takes is kept.
	public function test_a_size_and_a_source_are_held_to_characters_not_bytes(): void {
		$size = str_repeat( 'Ж', 30 );
		self::assertSame( $size, TableRow::read( array( 'size' => $size ) )?->size, '30 letters in 60 bytes' );
		self::assertNull( TableRow::read( array( 'size' => str_repeat( 'Ж', 41 ) ) ) );
		$source = str_repeat( '表', 150 );
		self::assertSame( $source, TableRow::read( array( 'size' => '8', 'source' => $source ) )?->source, '150 characters in 450 bytes' );
		self::assertTrue( TextLength::over( str_repeat( 'é', 41 ), 40 ) );
		self::assertFalse( TextLength::over( str_repeat( 'é', 40 ), 40 ) );
		self::assertFalse( TextLength::over( '', 0 ) );
		self::assertTrue( TextLength::over( "\xC3", 40 ), 'text that is not UTF-8 is never short enough' );
		$copies = array();
		foreach ( array( 'Domain/Spec/TableRow.php', 'Service/TypedChart.php', 'Service/SpecWriter.php' ) as $file ) {
			if ( 1 === preg_match( '/strlen\([^)]*\)\)?\s*[<>]=?\s*(?:TableRow|self)::MAX_(?:SIZE|SOURCE)/', (string) file_get_contents( __DIR__ . '/../../../../src/' . $file ) ) ) {
				$copies[] = $file;
			}
		}
		self::assertSame( array(), $copies, 'a size or a source counted in bytes' );
	}
}

