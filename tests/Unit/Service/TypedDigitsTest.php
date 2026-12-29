<?php
/**
 * Whether what was typed is a whole number of so many digits at most.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\TypedDigits;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's SRV-33: the settings, the slots and the settings' cards each wrote the pattern.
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

	public function test_no_reader_outside_the_domain_writes_the_pattern(): void {
		self::assertSame( array( 'Domain/Graphic/TypedWhole.php', 'Service/TypedDigits.php' ), SourceCode::matching( '/\\\\A\\\\d\{1,/' ) );
	}
}
