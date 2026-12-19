<?php
/**
 * The tests of the previous release's fixture name the release it holds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's G-2 (D-3587): the previous release's fixture has been 1.10.0's since D-3180, yet a test of
 * it was still titled for 1.7.0. A test that reads the fixture names no release in its title but the fixture's own.
 * Prose is not read: a comment may name the release a member arrived in.
 */
final class PreviousReleaseNamesTest extends TestCase {

	public function test_a_test_of_the_fixture_is_titled_for_no_release_but_the_fixtures(): void {
		$fixture = (array) json_decode( (string) file_get_contents( SourceCode::path( 'tests/Fixtures/previous-release/reaches.json' ) ), true );
		$release = str_replace( '.', '_', (string) $fixture['release'] );
		self::assertMatchesRegularExpression( '/^\d+_\d+_\d+$/', $release );
		$stale = array();
		foreach ( SourceCode::files( 'tests/Unit' ) as $file ) {
			$code = SourceCode::code( $file );
			if ( ! str_contains( $code, 'previous-release/' ) ) {
				continue;
			}
			preg_match_all( '/function (test_\w*?(\d+_\d+_\d+)\w*)\(/', $code, $titles, PREG_SET_ORDER );
			foreach ( $titles as $title ) {
				if ( $title[2] !== $release ) {
					$stale[] = basename( $file ) . ': ' . $title[1];
				}
			}
		}
		self::assertSame( array(), $stale, 'the fixture is ' . $fixture['release'] . '\'s' );
	}

	/**
	 * The 1.12.0 release audit's UPG-1 (D-3742): `loaded.json` was still 1.9.0's two releases on, so the unit test held
	 * `never-loaded.json` against a release two back. The file beside it names the release it was measured on, and it is
	 * the fixture's.
	 */
	public function test_the_loaded_classes_are_measured_on_the_release_the_fixture_holds(): void {
		$folder  = SourceCode::path( 'tests/Fixtures/previous-release/' );
		$fixture = (array) json_decode( (string) file_get_contents( $folder . 'reaches.json' ), true );
		self::assertFileExists( $folder . 'loaded.release', 'loaded.json is a measure of one release: name it (tools/upgrade/loaded-check.php prints the run\'s list)' );
		self::assertSame( $fixture['release'], trim( (string) file_get_contents( $folder . 'loaded.release' ) ), 'loaded.json is the fixture\'s release\'s' );
	}
}
