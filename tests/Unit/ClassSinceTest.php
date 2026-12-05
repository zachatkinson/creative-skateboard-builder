<?php
/**
 * Every class this release adds says so.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The M17 second pass's CORE-11 (D-1636): three classes new in 1.7.0 had no `@since` on their docblock. A class,
 * interface, trait or enum in `src` that the previous release did not ship (`members.json`) carries `@since` above
 * its declaration.
 */
final class ClassSinceTest extends TestCase {

	private const ROOT = __DIR__ . '/../../';

	public function test_each_class_the_previous_release_lacks_has_its_since(): void {
		$shipped = (array) json_decode( (string) file_get_contents( self::ROOT . 'tests/Fixtures/previous-release/members.json' ), true );
		self::assertGreaterThan( 100, count( $shipped ) );
		$missing = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . 'src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$code = (string) file_get_contents( (string) $file );
			if ( 1 !== preg_match( '/^namespace ([\w\\\\]+);/m', $code, $space ) || 1 !== preg_match( '/^(?:(?:final|abstract|readonly) )*(?:class|interface|trait|enum) (\w+)/m', $code, $type, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			$name = $space[1] . '\\' . $type[1][0];
			if ( isset( $shipped[ $name ] ) ) {
				continue;
			}
			$head = substr( $code, 0, (int) $type[0][1] );
			$doc  = substr( $head, (int) strrpos( $head, '/**' ) );
			if ( ! str_contains( $doc, '@since' ) ) {
				$missing[] = $name;
			}
		}
		self::assertSame( array(), $missing );
	}

	// The 1.8.0 release audit's UPD-9: the classes moved to Words\ in 1.8.0 still said @since 1.7.0, their old names'
	// version. A class the previous release lacks says this release first; one that replaces a name says which.
	public function test_each_class_the_previous_release_lacks_is_since_this_release(): void {
		$shipped = (array) json_decode( (string) file_get_contents( self::ROOT . 'tests/Fixtures/previous-release/members.json' ), true );
		preg_match( "/define\\( 'CBUILD_VERSION', '([^']+)' \\);/", (string) file_get_contents( self::ROOT . 'creative-skateboard-builder.php' ), $version );
		self::assertNotEmpty( $version[1] ?? '' );
		$older = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( self::ROOT . 'src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			$code = (string) file_get_contents( (string) $file );
			if ( 1 !== preg_match( '/^namespace ([\w\\\\]+);/m', $code, $space ) || 1 !== preg_match( '/^(?:(?:final|abstract|readonly) )*(?:class|interface|trait|enum) (\w+)/m', $code, $type, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}
			$name = $space[1] . '\\' . $type[1][0];
			$head = substr( $code, 0, (int) $type[0][1] );
			$doc  = substr( $head, (int) strrpos( $head, '/**' ) );
			if ( ! isset( $shipped[ $name ] ) && 1 === preg_match( '/@since (\S+)/', $doc, $since ) && $since[1] !== $version[1] ) {
				$older[] = $name . ' @since ' . $since[1];
			}
		}
		sort( $older );
		self::assertSame( array(), $older );
	}
}
