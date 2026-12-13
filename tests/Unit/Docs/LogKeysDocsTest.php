<?php
/**
 * PRIVACY.md's `cbuild_logged_<what>` row names each once-an-hour log key the code writes, and so does the lane's reset.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Docs;

use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's DOCS-9 (D-2445): the row for `cbuild_logged_<what>` listed the keys up to 1.7.0, and 1.9.0
 * writes the graphics' own. Each key passed to `->hourly(` in `src/`, and each mark passed to `RouteGuard`, is in the
 * row: a whole literal as `key`, a literal with more joined to it by its start, `` `prefix``, and a variable by the
 * literal union its `@param` declares in the same file.
 */
final class LogKeysDocsTest extends TestCase {

	private const ROOT = __DIR__ . '/../../../';

	public function test_the_logged_transients_row_names_each_hourly_key(): void {
		self::assertSame( 1, preg_match( '/^\| Transient \| `cbuild_logged_<what>` \|[^\n]*$/m', (string) file_get_contents( self::ROOT . 'docs/PRIVACY.md' ), $row ), 'PRIVACY.md\'s cbuild_logged_ row' );
		$keys = $this->keys();
		self::assertGreaterThan( 10, count( $keys ) );
		$missing = array();
		foreach ( $keys as $key ) {
			if ( ! str_contains( $row[0], $key ) ) {
				$missing[] = $key;
			}
		}
		self::assertSame( array(), array_values( $missing ) );
	}

	/**
	 * D-3070: the lane's reset (`tools/lane-reset.php`) deletes by name each key that is a whole name, since a
	 * persistent object cache keeps no row to find one by. Its list is those keys, no more and no fewer.
	 */
	public function test_the_lanes_reset_names_each_hourly_key_that_is_a_whole_name(): void {
		require_once self::ROOT . 'tools/lane-reset.php';
		$whole = array();
		foreach ( $this->keys() as $key ) {
			if ( str_ends_with( $key, '`' ) ) {
				$whole[] = trim( $key, '`' );
			}
		}
		sort( $whole );
		self::assertSame( $whole, cbuild_lane_reset_logged() );
	}

	/**
	 * Each key `src/` writes, as the row holds it: `` `key` `` for a whole name, `` `prefix `` for a name's start.
	 *
	 * @return list<string>
	 */
	private function keys(): array {
		$keys = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . 'src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$path = (string) $file;
			if ( ! str_ends_with( $path, '.php' ) ) {
				continue;
			}
			$source = (string) file_get_contents( $path );
			preg_match_all( "/->hourly\\(\\s*([^,]+),|RouteGuard::(?:around|failed)\\([^;]*?,\\s*('[a-z0-9_]+')\\s*,/", $source, $calls, PREG_SET_ORDER );
			foreach ( $calls as $call ) {
				// A route's mark is a prefix: RouteGuard joins the failure's hash to it.
				$argument = isset( $call[2] ) && '' !== $call[2] ? $call[2] . ' .' : trim( $call[1] );
				if ( '' === $argument || str_starts_with( $argument, 'string $' ) ) {
					continue;
				}
				foreach ( $this->keysOf( $argument, $source, $path ) as $key ) {
					$keys[] = $key;
				}
			}
		}
		return array_values( array_unique( $keys ) );
	}

	/**
	 * What the row must hold for one call's first argument.
	 *
	 * @return list<string>
	 */
	private function keysOf( string $argument, string $source, string $path ): array {
		if ( 1 === preg_match( "/^'([a-z0-9_]+)'(\s*\.)?/", $argument, $literal ) ) {
			return array( isset( $literal[2] ) ? '`' . $literal[1] : '`' . $literal[1] . '`' );
		}
		if ( str_ends_with( $path, 'src/Rest/RouteGuard.php' ) && str_starts_with( $argument, '$mark .' ) ) {
			return array(); // The route's own mark, which its callers pass and this test reads from them.
		}
		self::assertSame( 1, preg_match( '/^\$(\w+)$/', $argument, $variable ), "{$path}: a key the test cannot read, {$argument}" );
		self::assertSame( 1, preg_match( '/@param ((?:\'[a-z0-9_]+\'\|?)+) \$' . $variable[1] . '\b/', $source, $union ), "{$path}: \${$variable[1]} has no literal union" );
		preg_match_all( "/'([a-z0-9_]+)'/", $union[1], $names );
		return array_map( static fn ( string $name ): string => '`' . $name . '`', $names[1] );
	}
}
