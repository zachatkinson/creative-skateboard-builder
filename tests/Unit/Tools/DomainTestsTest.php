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

	// The 1.14.0 audit's TUNIT-12: a name written whole anywhere in the code, or in a group use, loads its class too.
	public function test_no_domain_test_imports_a_class_outside_the_domain(): void {
		$found = array();
		foreach ( SourceCode::files( 'tests/Unit/Domain' ) as $path ) {
			foreach ( self::outside( SourceCode::code( $path ) ) as $class ) {
				$found[] = $path . ': ' . $class;
			}
		}
		sort( $found );
		self::assertSame( array(), $found );
	}

	public function test_a_use_a_name_written_whole_and_a_group_use_are_each_read(): void {
		$code = "use CreativeBranding\\SkateboardBuilder\\Rest\\BuildArguments;\n"
			. "use CreativeBranding\\SkateboardBuilder\\{Domain\\Kit\\Kit, Front\\Builder};\n"
			. "use CreativeBranding\\SkateboardBuilder\\Domain\\Fit\\FitEngine;\n"
			. "\$a = new \\CreativeBranding\\SkateboardBuilder\\Service\\ShopFit();\n"
			. "\$b = \\CreativeBranding\\SkateboardBuilder\\Tests\\Support\\Domain\\Shop::kit();\n";
		self::assertSame( array( 'Rest\\BuildArguments', 'Service\\ShopFit', 'Front\\Builder' ), self::outside( $code ) );
	}

	/**
	 * The plugin's classes outside the domain and the tests' support that code names, by their names from the
	 * plugin's namespace.
	 *
	 * @param string $code The code.
	 * @return list<string>
	 */
	private static function outside( string $code ): array {
		$names = array();
		preg_match_all( '/CreativeBranding\\\\SkateboardBuilder\\\\\{([^}]*)\}/', $code, $groups );
		foreach ( $groups[1] as $group ) {
			foreach ( explode( ',', $group ) as $name ) {
				$names[] = trim( (string) preg_replace( '/\s+as\s+\w+$/', '', trim( $name ) ) );
			}
		}
		preg_match_all( '/CreativeBranding\\\\SkateboardBuilder\\\\([\w\\\\]+)/', $code, $whole );
		$names = array_merge( $whole[1], $names );
		return array_values( array_filter( $names, static fn( string $name ): bool => '' !== $name && 1 !== preg_match( '/^(?:Domain|Tests)\\\\/', $name ) ) );
	}
}
