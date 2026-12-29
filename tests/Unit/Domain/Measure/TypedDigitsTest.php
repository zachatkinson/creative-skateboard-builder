<?php
/**
 * Whether what was typed is a whole number of so many digits at most.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Measure;

use CreativeBranding\SkateboardBuilder\Domain\Measure\TypedDigits;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-33: the settings, the slots, the settings' cards and the graphics' whole numbers each
 * wrote the pattern.
 */
final class TypedDigitsTest extends TestCase {

	public function test_digits_alone_up_to_the_cap(): void {
		self::assertTrue( TypedDigits::are( '7', 3 ) );
		self::assertTrue( TypedDigits::are( '120', 3 ) );
		self::assertFalse( TypedDigits::are( '1200', 3 ) );
		self::assertFalse( TypedDigits::are( '', 3 ) );
		self::assertFalse( TypedDigits::are( '1.5', 3 ) );
		self::assertFalse( TypedDigits::are( "12\n", 3 ) );
		self::assertFalse( TypedDigits::are( '-1', 3 ) );
	}

	// The 1.14.0 release read's RR-D-6: PromisedDays wrote it with [0-9], which the test did not read.
	public function test_no_other_reader_writes_the_pattern(): void {
		self::assertSame( array( 'Domain/Measure/TypedDigits.php' ), SourceCode::matching( '/\\\\A(?:\\\\d|\\[0-9\\])\{1,/' ) );
	}
}
