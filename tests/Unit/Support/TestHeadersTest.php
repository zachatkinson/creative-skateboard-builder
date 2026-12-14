<?php
/**
 * Tests of the suite's own file headers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * PHPCS leaves `tests/` out, so nothing held the suite's headers: three files had none, and ten named the package
 * two other ways (the 1.11.0 release audit's ALL-K4-15 and ALL-K5-22). Each test and support file opens with a
 * docblock that names the suite's one package. The fixtures and the rules' data are code under test, and left out.
 */
final class TestHeadersTest extends TestCase {

	public function test_each_test_file_opens_with_a_docblock_naming_the_suites_package(): void {
		$off = array();
		foreach ( SourceCode::files( 'tests' ) as $name ) {
			if ( 1 === preg_match( '#^tests/(Fixtures|e2e)/|/data/#', $name ) ) {
				continue;
			}
			$code = (string) file_get_contents( SourceCode::path( $name ) );
			if ( 1 !== preg_match( '#\A<\?php\n/\*\*\n \* [^\n]+\n(?: \*[^\n]*\n)*? \* @package CreativeBranding\\\\SkateboardBuilder\\\\Tests\n \*/\n#', $code ) ) {
				$off[] = $name;
			}
		}
		self::assertSame( array(), $off );
	}
}
