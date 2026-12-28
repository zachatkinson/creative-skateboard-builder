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

	/**
	 * The shopper's files whose reasons wave B2b of 1.14.0 left to their lane: each still names 1.6.0 or 1.9.0, and
	 * the lead rewords them as these were reworded, then empties this list, at the lanes' landing.
	 */
	private const LANE_A = array(
		'src/Front/BuildLink.php',
		'src/Front/BuilderPage.php',
		'src/Front/PageTitle.php',
		'src/Front/StateAnswer.php',
	);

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

	// The 1.14.0 whole read's SRV-19 and SRV-94: a reason that cites the previous release's fixtures (its container's
	// services, its members or its reaches) named only 1.6.0 or 1.9.0, though the fixtures are 1.13.0's. Such a reason
	// names the previous release, whatever older ones it tells the history of.
	public function test_each_reason_that_cites_the_previous_releases_fixtures_names_it(): void {
		self::assertSame( 1, preg_match( "/^schemas='([^']+)'/m", (string) file_get_contents( SourceCode::path( 'tools/upgrade-releases.sh' ) ), $schemas ) );
		$releases = array_map( static fn( string $pair ): string => explode( ':', $pair )[0], explode( ' ', $schemas[1] ) );
		$previous = (string) end( $releases );
		$stale    = array();
		foreach ( SourceCode::files() as $file ) {
			preg_match_all( '/@api (.+(?:\n\s*\*      .+)*)/', (string) file_get_contents( SourceCode::path( $file ) ), $reasons );
			foreach ( $reasons[1] as $reason ) {
				if ( 1 !== preg_match( '/services\.json|members\.json|reaches\.json|Previous(?:Container|Members|Reaches)Test/', $reason ) ) {
					continue;
				}
				if ( ! str_contains( $reason, $previous . "'s" ) && ! str_contains( strtolower( $reason ), "the previous release's" ) && ! in_array( $file, self::LANE_A, true ) ) {
					$stale[] = $file . ': ' . strtok( $reason, "\n" );
				}
			}
		}
		self::assertSame( array(), $stale, 'the previous release is ' . $previous );
	}
}
