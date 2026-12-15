<?php
/**
 * No line of the plugin's PHP ends in a space or a tab.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-C-10 (D-3338): nine lines in src/ ended in a space after a closing parenthesis, which
 * `composer lint` passed, as WordPress's ruleset leaves that case to a sniff that did not see it.
 */
final class TrailingSpaceTest extends TestCase {

	public function test_no_line_ends_in_a_space_or_a_tab(): void {
		$found = array();
		foreach ( array_merge( SourceCode::files( 'src' ), SourceCode::files( 'templates' ) ) as $file ) {
			foreach ( preg_split( '/\R/', (string) file_get_contents( SourceCode::path( $file ) ) ) ?: array() as $at => $line ) {
				if ( 1 === preg_match( '/[ \t]$/', $line ) ) {
					$found[] = $file . ':' . ( $at + 1 );
				}
			}
		}
		self::assertSame( array(), $found );
	}
}
