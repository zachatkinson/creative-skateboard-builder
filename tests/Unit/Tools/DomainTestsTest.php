<?php
/**
 * The domain's tests load the domain alone.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The domain's coverage run (phpunit-domain.xml.dist) has the autoloader alone, so a class outside the domain
 * ends PHP at its direct-access guard, and the run dies with "Premature end of PHP process" (CI on 0cebad7c, where
 * KeyPatternTest loaded Rest\BuildArguments). Only the domain and the tests' own support may be imported there.
 */
final class DomainTestsTest extends TestCase {

	public function test_no_domain_test_imports_a_class_outside_the_domain(): void {
		$found = array();
		foreach ( SourceCode::files( 'tests/Unit/Domain' ) as $path ) {
			$matched = preg_match_all( '/^use\s+(?:function\s+)?CreativeBranding\\\\SkateboardBuilder\\\\(?!Domain\\\\|Tests\\\\)([\w\\\\]+);/m', SourceCode::code( $path ), $uses );
			if ( $matched > 0 ) {
				foreach ( $uses[1] as $class ) {
					$found[] = $path . ': ' . $class;
				}
			}
		}
		sort( $found );
		self::assertSame( array(), $found );
	}
}
