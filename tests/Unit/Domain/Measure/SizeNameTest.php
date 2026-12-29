<?php
/**
 * A size's name.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Measure;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\SizeName;
use PHPUnit\Framework\TestCase;

/**
 * A size is named `8.25in` or `54mm`, and the name reads back as the size (S3-3, C-111).
 */
final class SizeNameTest extends TestCase {

	public function test_a_size_is_named_with_no_trailing_zeros_and_its_unit(): void {
		self::assertSame( '8.25in', SizeName::of( Measure::inches( 82500 ) ) );
		self::assertSame( '8in', SizeName::of( Measure::inches( 80000 ) ) );
		self::assertSame( '54mm', SizeName::of( Measure::millimetres( 540000 ) ) );
		self::assertSame( '0.0625in', SizeName::of( Measure::inches( 625 ) ) );
	}

	// The 1.6.0 audit's S3-3: a size's name is read where it is written, so the two never drift.
	public function test_a_size_named_reads_back_as_itself_and_nothing_else_reads(): void {
		foreach ( array( Measure::inches( 82500 ), Measure::inches( 80000 ), Measure::millimetres( 540000 ), Measure::millimetres( 2160000 ) ) as $size ) {
			$read = SizeName::read( SizeName::of( $size ) );
			self::assertNotNull( $read );
			self::assertTrue( $size->equals( $read ), SizeName::of( $size ) );
			self::assertSame( $size->unit, $read->unit );
		}
		foreach ( array( "8.25in\n", '8.25', '8.25 in', 'in', '1234567in', '8.12345in', '8.25cm', '', '-8in' ) as $not ) {
			self::assertNull( SizeName::read( $not ), var_export( $not, true ) );
		}
		self::assertSame( 1, preg_match( '/' . SizeName::PATTERN . '/', '8.25in' ) );
		self::assertSame( 0, preg_match( '/' . SizeName::PATTERN . '/', "8.25in\n" ) );
	}

	// The 1.14.0 audit's TDOM-B1: a size of a thousand units was named and not read back. A name takes six whole digits,
	// as the specs index and MeasureParser keep; MeasureWalkTest holds the round trip at any size up to there.
	public function test_a_size_of_a_thousand_units_or_more_reads_back(): void {
		foreach ( array( '1000mm' => Measure::millimetres( 10000000 ), '999999.9999in' => Measure::inches( 9999999999 ), '123456mm' => Measure::millimetres( 1234560000 ) ) as $name => $size ) {
			self::assertSame( $name, SizeName::of( $size ) );
			$read = SizeName::read( $name );
			self::assertNotNull( $read, $name );
			self::assertSame( $size->tenThousandths, $read->tenThousandths, $name );
			self::assertSame( $size->unit, $read->unit, $name );
		}
		self::assertNull( SizeName::read( '1000000in' ), 'seven whole digits, more than a spec holds' );
	}
}
