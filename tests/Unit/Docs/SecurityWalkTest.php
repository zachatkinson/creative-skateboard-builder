<?php
/**
 * SECURITY.md's access-control walk names each route in the release that added it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Docs;

use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's SEC-5 and DOCS-2 (D-2317): v1.7.0's A01 line said no route was added, and 1.7.0 added
 * `cbuild/v1/site-health/composed-pictures`; v1.9.0's named two of the four routes it added. Each route in the API
 * snapshot that HOOKS.md dates to 1.7.0 or later, when every release's walk has an A01 line (gate 40), is named in that
 * release's A01 line, a pattern's `(?P<token>…)` written `<token>`.
 */
final class SecurityWalkTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	public function test_each_route_is_walked_under_a01_in_the_release_that_added_it(): void {
		$snapshot = json_decode( (string) file_get_contents( self::ROOT . 'tests/Fixtures/api-surface.json' ), true );
		self::assertIsArray( $snapshot );
		self::assertIsArray( $snapshot['rest_routes'] );
		$hooks    = (string) file_get_contents( self::ROOT . 'docs/HOOKS.md' );
		$security = (string) file_get_contents( self::ROOT . 'docs/SECURITY.md' );
		self::assertSame( 1, preg_match( '/^### A01\b.*?(?=^### A02\b)/ms', $security, $a01 ), 'SECURITY.md\'s A01' );
		$unwalked = array();
		$walked   = 0;
		foreach ( $snapshot['rest_routes'] as $route ) {
			self::assertIsString( $route );
			self::assertSame( 1, preg_match( '/^\| `' . preg_quote( $route, '/' ) . '`[^|]*\| (\d+\.\d+\.\d+) \|/m', $hooks, $since ), "HOOKS.md's row for {$route}" );
			if ( version_compare( $since[1], '1.7.0', '<' ) ) {
				continue;
			}
			self::assertSame( 1, preg_match( '/^- \*\*v' . preg_quote( $since[1], '/' ) . ':\*\*.*$/m', $a01[0], $line ), "A01's v{$since[1]} line" );
			$named = (string) preg_replace( '/\(\?P<(\w+)>[^)]*\)/', '<$1>', $route );
			++$walked;
			if ( ! str_contains( $line[0], '`' . $named . '`' ) ) {
				$unwalked[] = $since[1] . ' ' . $named;
			}
		}
		self::assertGreaterThan( 0, $walked );
		self::assertSame( array(), $unwalked );
	}
}
