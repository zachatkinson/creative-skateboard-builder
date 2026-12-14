<?php
/**
 * The services' constants are typed.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-C-11 (D-3337): src/Service held 143 untyped constants beside the typed ones its newer classes
 * write (STANDARDS.md, Typed constants). Each is typed, but an array in an enum, which PHPCompatibility's ForbiddenNames
 * sniff reads as a constant named `array` (D-3328).
 */
final class TypedConstantsTest extends TestCase {

	public function test_each_constant_in_a_service_is_typed(): void {
		$untyped = array();
		foreach ( glob( __DIR__ . '/../../../src/Service/{,*/}*.php', GLOB_BRACE ) ?: array() as $file ) {
			$code = (string) file_get_contents( $file );
			$enum = 1 === preg_match( '/^enum /m', $code );
			preg_match_all( '/^\t(?:(?:public|private|protected|final) )*const ([A-Z_][A-Z0-9_]*) *= *(.*)$/m', $code, $found, PREG_SET_ORDER );
			foreach ( $found as $constant ) {
				if ( ! ( $enum && str_starts_with( $constant[2], 'array(' ) ) ) {
					$untyped[] = basename( $file ) . ': ' . $constant[1];
				}
			}
		}
		self::assertSame( array(), $untyped );
	}
}
