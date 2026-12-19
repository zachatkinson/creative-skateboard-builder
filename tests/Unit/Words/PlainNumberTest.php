<?php
/**
 * PlainNumber.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
use PHPUnit\Framework\TestCase;

/**
 * The 1.12.0 release audit's I18N-2 to I18N-6 (D-3742): WordPress writes French's thousands separator as the entity
 * `&nbsp;`, which text sinks draw as written. One helper gives the character.
 */
final class PlainNumberTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_thousands'], $GLOBALS['cbuild_test_decimal'] );
	}

	public function test_a_french_thousands_separator_is_a_no_break_space_not_an_entity(): void {
		$GLOBALS['cbuild_test_thousands'] = '&nbsp;';
		self::assertSame( "10\u{A0}000", PlainNumber::of( 10000 ) );
		self::assertSame( "1\u{A0}200", PlainNumber::of( 1200 ) );
	}

	public function test_decimals_and_the_languages_separators_pass_through(): void {
		$GLOBALS['cbuild_test_thousands'] = '&nbsp;';
		$GLOBALS['cbuild_test_decimal']   = ',';
		self::assertSame( "1\u{A0}234,5", PlainNumber::of( 1234.5, 1 ) );
		self::assertSame( '0,125', PlainNumber::of( 0.125, 3 ) );
	}

	public function test_an_english_number_is_unchanged(): void {
		self::assertSame( '10,000', PlainNumber::of( 10000 ) );
		self::assertSame( '7', PlainNumber::of( 7 ) );
	}
}
