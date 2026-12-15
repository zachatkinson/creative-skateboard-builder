<?php
/**
 * An `@api` kept for the previous release names that release.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Install;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's G-3 (D-3568): `MigrationRegistry::keys()` was kept `@api` because "1.6.0 calls `keys()`
 * by name", four releases after the pinned previous release moved on, and four more methods said the same. A reason
 * kept for the previous release's calls names that release, the newest in `tools/upgrade-releases.sh`' list, so it is
 * checked again when the pin moves.
 */
final class ApiReasonsTest extends TestCase {

	public function test_each_reason_kept_for_the_previous_release_names_it(): void {
		self::assertSame( 1, preg_match( "/^schemas='([^']+)'/m", (string) file_get_contents( SourceCode::path( 'tools/upgrade-releases.sh' ) ), $schemas ) );
		$releases = array_map( static fn( string $pair ): string => explode( ':', $pair )[0], explode( ' ', $schemas[1] ) );
		$previous = (string) end( $releases );
		$stale    = array();
		foreach ( SourceCode::files() as $file ) {
			preg_match_all( '/@api The previous release\'s container pins it[^:]*: (\d+\.\d+\.\d+) calls/', (string) file_get_contents( SourceCode::path( $file ) ), $found );
			foreach ( $found[1] as $version ) {
				if ( $previous !== $version ) {
					$stale[] = $file . ': ' . $version;
				}
			}
		}
		self::assertSame( array(), $stale, 'the previous release is ' . $previous );
	}
}
