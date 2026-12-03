<?php
/**
 * A number counted in a sentence goes through _n().
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The 1.7.0 audit's UX-5 (D-1798): CLAUDE.md's "_n() for counts". A number followed by what it counts ("%d rows",
 * "%2$d presets") in a string through __() or _x() gives a language with several plural forms one form for every
 * number. A number that is a place ("row %2$d of %3$d") or one end of a range ("from %1$d to %2$d") counts nothing.
 */
final class CountsInSentencesTest extends TestCase {

	private const ROOT = __DIR__ . '/../../';

	public function test_no_count_in_a_sentence_is_translated_without_its_plural(): void {
		$counted = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				$name = str_replace( '\\', '/', substr( (string) $file, strlen( self::ROOT ) ) );
				if ( ! str_ends_with( $name, '.php' ) ) {
					continue;
				}
				foreach ( (array) file( (string) $file ) as $number => $line ) {
					if ( 1 === preg_match( "/(?<![a-z_])(?:__|_x|esc_html__|esc_attr__|esc_html_e|_e)\\( '(?:[^'\\\\]|\\\\.)*%(?:\\d+\\$)?d (?!(?:of|to|and|or)\\b)[a-z]/", (string) $line ) ) {
						$counted[] = $name . ':' . ( $number + 1 );
					}
				}
			}
		}
		self::assertSame( array(), $counted );
	}
}
