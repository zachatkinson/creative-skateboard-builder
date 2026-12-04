<?php
/**
 * The domain's tests load the domain alone.
 *
 * @package CreativeSkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

/**
 * The domain's coverage run (phpunit-domain.xml.dist) has the autoloader alone, so a class outside the domain
 * ends PHP at its direct-access guard, and the run dies with "Premature end of PHP process" (CI on 0cebad7c, where
 * KeyPatternTest loaded Rest\BuildArguments). Only the domain and the tests' own support may be imported there.
 */
final class DomainTestsTest extends TestCase {

	public function test_no_domain_test_imports_a_class_outside_the_domain(): void {
		$root  = dirname( __DIR__, 3 );
		$found = array();
		$files = new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( $root . '/tests/Unit/Domain', \FilesystemIterator::SKIP_DOTS ) );
		foreach ( $files as $file ) {
			$path = (string) $file;
			if ( ! str_ends_with( $path, '.php' ) ) {
				continue;
			}
			$matched = preg_match_all( '/^use\s+(?:function\s+)?CreativeBranding\\\\SkateboardBuilder\\\\(?!Domain\\\\|Tests\\\\)([\w\\\\]+);/m', (string) file_get_contents( $path ), $uses );
			if ( $matched > 0 ) {
				foreach ( $uses[1] as $class ) {
					$found[] = substr( $path, strlen( $root ) + 1 ) . ': ' . $class;
				}
			}
		}
		sort( $found );
		self::assertSame( array(), $found );
	}
}
