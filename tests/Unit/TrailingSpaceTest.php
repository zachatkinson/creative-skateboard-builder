<?php
/**
 * No line of the plugin's PHP ends in a space or a tab.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-C-10 (D-3338): nine lines in src/ ended in a space after a closing parenthesis, which
 * `composer lint` passed, as WordPress's ruleset leaves that case to a sniff that did not see it.
 */
final class TrailingSpaceTest extends TestCase {

	public function test_no_line_ends_in_a_space_or_a_tab(): void {
		$root  = __DIR__ . '/../../';
		$found = array();
		foreach ( array( 'src', 'templates' ) as $folder ) {
			foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . $folder, \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
				if ( ! str_ends_with( (string) $file, '.php' ) ) {
					continue;
				}
				foreach ( preg_split( '/\R/', (string) file_get_contents( (string) $file ) ) ?: array() as $at => $line ) {
					if ( 1 === preg_match( '/[ \t]$/', $line ) ) {
						$found[] = substr( (string) $file, strlen( $root ) ) . ':' . ( $at + 1 );
					}
				}
			}
		}
		self::assertSame( array(), $found );
	}
}
