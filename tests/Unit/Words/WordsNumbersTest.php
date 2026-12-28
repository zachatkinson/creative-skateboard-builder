<?php
/**
 * The numbers in the plugin's words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\GraphicEmailWords;
use PHPUnit\Framework\TestCase;

/**
 * The 1.12.0 release audit's I18N-2 to I18N-6 (D-3742): the words an email's text carries, and the order's notes, ask
 * `PlainNumber` for a number, as a plain-text sink shows WordPress's `&nbsp;` as written. Covers `waiting()` and the
 * source of `src/Words` and `src/Order`; the other words are held by the source scan.
 */
final class WordsNumbersTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_thousands'] );
	}

	public function test_a_count_in_an_emails_words_has_no_entity_in_french(): void {
		$GLOBALS['cbuild_test_thousands'] = '&nbsp;';
		self::assertSame( "Order #7 has 1\u{A0}200 graphics to approve or refuse before they print.", GraphicEmailWords::waiting( '7', 1200 ) );
	}

	public function test_no_word_asks_wordpress_for_a_number_directly(): void {
		// Every file under each folder, Order/Email/ too (the 1.14.0 audit's TUNIT-14).
		foreach ( array_merge( SourceCode::files( 'src/Words' ), SourceCode::files( 'src/Order' ) ) as $file ) {
			if ( 'src/Words/PlainNumber.php' === $file ) {
				continue; // The one home.
			}
			self::assertStringNotContainsString( 'number_format_i18n(', SourceCode::code( $file ), $file );
		}
	}
}
