<?php
/**
 * No two blank lines in a row in the plugin's PHP.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-17 (D-3570): 28 places in src/ and templates/ held two blank lines in a row, between
 * methods, after a class's opening line or before its end, which `composer lint` passed: WordPress's rulesets check
 * blank lines inside a function alone. One blank line separates; a second says nothing.
 */
final class BlankLinesTest extends TestCase {

	public function test_no_file_holds_two_blank_lines_in_a_row(): void {
		$found = array();
		foreach ( array_merge( SourceCode::files( 'src' ), SourceCode::files( 'templates' ) ) as $file ) {
			$lines = preg_split( '/\R/', (string) file_get_contents( SourceCode::path( $file ) ) ) ?: array();
			foreach ( $lines as $at => $line ) {
				if ( $at > 0 && '' === trim( $line ) && '' === trim( $lines[ $at - 1 ] ) && $at < count( $lines ) - 1 ) {
					$found[] = $file . ':' . ( $at + 1 );
				}
			}
		}
		self::assertSame( array(), $found );
	}
}
