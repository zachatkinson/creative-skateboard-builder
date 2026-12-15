<?php
/**
 * A sentence the plugin says is written in its code once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * D-1085's rule that a message with two homes is a should-fix, held once for the whole plugin. The 1.11.0 release
 * audit's D-3 (D-3544) held it for the shopper's pages, the cart, the order, the routes and the words, and its D-11
 * (D-3565) for the admin, the CLI and Site Health, in two tests with different patterns: the admin's read no `_e()`,
 * `esc_html_e()` or `esc_attr_e()`, so a sentence echoed twice in an admin template passed, and neither read
 * `src/Service`, `src/Adapter`, `src/Support` or the emails' templates. Its after-fixes N-3 (D-3622): one test reads
 * every translated sentence (a string ending in a full stop, as written, singular form for a plural) in all of `src/`
 * and `templates/`, by every translation call either read, and refuses one written twice, in one file or two.
 */
final class OneHomeSentencesTest extends TestCase {

	/**
	 * A translation call and its first string, as written.
	 */
	private const string CALLED = "/\\b(?:__|_e|_x|_n|esc_html__|esc_html_e|esc_attr__|esc_attr_e|esc_html_x|esc_attr_x)\\(\\s*('(?:[^'\\\\]|\\\\.)*\\.')/";

	public function test_each_sentence_is_written_once(): void {
		$homes = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( SourceCode::files( $folder ) as $file ) {
				preg_match_all( self::CALLED, SourceCode::code( $file ), $found );
				foreach ( $found[1] as $sentence ) {
					$homes[ $sentence ][] = $file;
				}
			}
		}
		$twice = array();
		foreach ( $homes as $sentence => $files ) {
			if ( count( $files ) > 1 ) {
				$twice[] = $sentence . ': ' . implode( ', ', $files );
			}
		}
		self::assertSame( array(), $twice );
	}
}
