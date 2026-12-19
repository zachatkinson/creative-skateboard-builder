<?php
/**
 * No whole-number conversion in the plugin's own words.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../tools/i18n-lib.php';

/**
 * I18N-9 (the 1.12.0 release audit, D-3742), closing ALL-D-11: a number in a sentence is `%s`, filled by
 * `Words\PlainNumber` or `number_format_i18n()`, so a language's own digits and separators reach it. `tools/i18n-check.php`
 * holds the POT to the same rule at the landing; this holds the source as it is written.
 */
final class NoIntegerPlaceholdersTest extends TestCase {

	public function test_no_translatable_string_holds_a_whole_number_conversion(): void {
		$sentence = "/\\b(?:__|_e|_n|_x|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/";
		$held     = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( SourceCode::files( $folder ) as $file ) {
				preg_match_all( $sentence, (string) file_get_contents( SourceCode::path( $file ) ), $said );
				foreach ( $said[1] as $words ) {
					if ( array() !== cbuild_integer_placeholders( $words ) ) {
						$held[] = $file . ': ' . $words;
					}
				}
			}
		}
		self::assertSame( array(), $held );
	}
}
