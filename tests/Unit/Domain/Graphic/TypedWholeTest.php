<?php
/**
 * A whole number as a field of the settings sends it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\TypedWhole;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's COH-P's P-6 (D-2985): one rule for the number fields of the graphics' and the printing's
 * settings, and no file of `src/` writes the pattern again.
 */
final class TypedWholeTest extends TestCase {

	public function test_one_to_five_digits_and_nothing_else_is_a_whole_number(): void {
		foreach ( array( '0', '7', '300', '99999', '00012' ) as $typed ) {
			self::assertTrue( TypedWhole::is( $typed ), $typed );
		}
		foreach ( array( '', ' ', '100000', '-1', '+1', '1.0', '1,000', ' 12', '12 ', "12\n", '1e3', 'twelve', '१२' ) as $typed ) {
			self::assertFalse( TypedWhole::is( $typed ), var_export( $typed, true ) );
		}
	}

	public function test_a_typed_number_is_read_only_within_its_range(): void {
		self::assertSame( 12, TypedWhole::within( '12', 1, 20 ) );
		self::assertSame( 12, TypedWhole::within( '00012', 1, 20 ), 'its value, not its digits' );
		self::assertSame( 1, TypedWhole::within( '1', 1, 20 ) );
		self::assertSame( 20, TypedWhole::within( '20', 1, 20 ) );
		self::assertNull( TypedWhole::within( '0', 1, 20 ) );
		self::assertNull( TypedWhole::within( '21', 1, 20 ) );
		self::assertNull( TypedWhole::within( '12.0', 1, 20 ), 'not a whole number, though a cast would read 12' );
		self::assertNull( TypedWhole::within( '', 0, 20 ), 'nothing typed is not 0' );
	}

	/**
	 * Read by `SourceCode`, comments left out, in any of the pattern's spellings: `\d`, `[0-9]` or `[\d]` (the 1.11.0
	 * release audit's ALL-K3-15).
	 */
	public function test_no_file_writes_the_pattern_of_its_own(): void {
		// From 1.14.0 it asks `Measure\TypedDigits` with its cap of five, as every reader of a typed whole number does
		// (SRV-33), so no file writes the five-digit pattern itself.
		self::assertSame( array(), SourceCode::matching( '/(?:\\\\d|\[0-9\]|\[\\\\d\])\{1,5\}/' ) );
		self::assertStringContainsString( 'TypedDigits::are( $typed, 5 )', SourceCode::code( 'src/Domain/Graphic/TypedWhole.php' ) );
	}
}
