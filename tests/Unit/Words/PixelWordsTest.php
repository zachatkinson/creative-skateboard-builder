<?php
/**
 * Pixels, said as a counted noun.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use CreativeBranding\SkateboardBuilder\Words\PixelWords;
use PHPUnit\Framework\TestCase;

/**
 * I18N-10 (the 1.12.0 release audit, D-3742): "pixels" follows a number, so a language whose plural depends on it
 * (Polish, Russian, Arabic) writes the noun through `_n()`. One class says a count of pixels and a size, and no msgid
 * writes "pixels" after a placeholder of its own.
 */
final class PixelWordsTest extends TestCase {

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_thousands'] );
	}

	public function test_a_count_of_pixels_is_a_plural_of_its_number(): void {
		self::assertSame( '1 pixel', PixelWords::of( 1 ) );
		self::assertSame( '1,200 pixels', PixelWords::of( 1200 ) );
	}

	public function test_a_size_is_a_plural_of_the_number_the_noun_follows(): void {
		self::assertSame( '4,800 by 1 pixel', PixelWords::by( 4800, 1 ) );
		self::assertSame( '4,800 by 3,000 pixels', PixelWords::by( 4800, 3000 ) );
	}

	public function test_the_numbers_have_no_entity_in_french(): void {
		$GLOBALS['cbuild_test_thousands'] = '&nbsp;';
		self::assertSame( "4\u{A0}800 by 3\u{A0}000 pixels", PixelWords::by( 4800, 3000 ) );
	}

	public function test_no_sentence_writes_pixels_after_a_placeholder_of_its_own(): void {
		$sentence = "/\\b(?:__|_e|esc_html__|esc_html_e)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/";
		$held     = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( SourceCode::files( $folder ) as $file ) {
				preg_match_all( $sentence, (string) file_get_contents( SourceCode::path( $file ) ), $said );
				foreach ( $said[1] as $words ) {
					if ( 1 === preg_match( '/%(?:\d\$)?s pixels\b/', $words ) ) {
						$held[] = $file . ': ' . $words;
					}
				}
			}
		}
		self::assertSame( array(), $held );
	}
}
