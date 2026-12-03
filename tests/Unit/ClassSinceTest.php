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
}
