<?php
/**
 * The previous release's kit schemas, that RollbackTest holds a kit saved here to, are that release's own.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

/**
 * The 1.8.0 release audit's UPD-1 (D-2034): `tests/Fixtures/previous-schemas/` held 1.5.0's `kit-settings.json` two
 * releases on, so RollbackTest held 1.8.0's kits to a schema no shop rolls back to. Each fixture is held equal to
 * `git show v<release>:schema/<file>`, the release named by `tests/Fixtures/previous-release/reaches.json`, which a
 * release refreshes with the rest of the previous release's fixtures.
 */
final class PreviousSchemasTest extends TestCase {

	public function test_each_previous_schema_is_the_previous_releases_own(): void {
		$root    = dirname( __DIR__, 3 );
		$reaches = json_decode( (string) file_get_contents( $root . '/tests/Fixtures/previous-release/reaches.json' ), true );
		self::assertIsArray( $reaches );
		$release = $reaches['release'] ?? null;
		self::assertIsString( $release, 'reaches.json names its release' );
		$tag = 'v' . $release;
		exec( 'git -C ' . escapeshellarg( $root ) . ' rev-parse --verify --quiet ' . escapeshellarg( $tag . '^{commit}' ) . ' 2>/dev/null', $output, $status );
		if ( 0 !== $status ) {
			self::markTestSkipped( $tag . ' is not in this checkout; the fixtures stand for it' );
		}
		$files = glob( $root . '/tests/Fixtures/previous-schemas/*.json' );
		self::assertIsArray( $files );
		self::assertCount( 8, $files, 'the seven kit documents\' schemas and the shop\'s settings\' (UPD-7, D-2281)' );
		$copy = (string) tempnam( sys_get_temp_dir(), 'cbuild-schema-' );
		try {
			foreach ( $files as $file ) {
				$name = basename( $file );
				exec( 'git -C ' . escapeshellarg( $root ) . ' show ' . escapeshellarg( $tag . ':schema/' . $name ) . ' > ' . escapeshellarg( $copy ) . ' 2>/dev/null', $output, $status );
				self::assertSame( 0, $status, $tag . ' has schema/' . $name );
				self::assertFileEquals( $copy, $file, $name . ' is ' . $tag . '\'s: git show ' . $tag . ':schema/' . $name . ' > tests/Fixtures/previous-schemas/' . $name );
			}
		} finally {
			unlink( $copy );
		}
	}
}
