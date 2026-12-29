<?php
/**
 * Gate 48's scanner: a method or a constructor called through reflection.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's TDOM-C4: PrintFloorTest called PrintSettings' private constructor through
 * `getConstructor()?->invoke()`, and gate 48 (D-3588) read only `new Reflection…(` and `Closure::bind(`. A call through
 * `getConstructor()` or `getMethod( '…' )` and `invoke()` or `invokeArgs()` is a reach too; a public one passes.
 */
final class GateReflectionTest extends TestCase {

	/**
	 * The gate's output on one test file, with no reach listed.
	 *
	 * @param string $code The test file's code.
	 */
	private static function scanned( string $code ): string {
		// The calls are written in parts here, so the gate reading this file does not take them for this test's own.
		$root   = dirname( __DIR__, 3 );
		$folder = sys_get_temp_dir() . '/cbuild-reflection-' . getmypid();
		if ( ! is_dir( $folder ) ) {
			mkdir( $folder );
		}
		file_put_contents( $folder . '/ReachTest.php', $code );
		file_put_contents( $folder . '/allowed.txt', '' );
		exec( 'cd ' . escapeshellarg( $root ) . ' && php tools/gate-reflection.php ' . escapeshellarg( $folder ) . ' ' . escapeshellarg( $folder . '/allowed.txt' ) . ' 2>&1', $lines );
		unlink( $folder . '/ReachTest.php' );
		unlink( $folder . '/allowed.txt' );
		rmdir( $folder );
		return implode( "\n", $lines );
	}

	public function test_a_private_constructor_or_method_called_through_reflection_is_a_reach(): void {
		$said = self::scanned(
			"<?php\nnamespace X;\nuse CreativeBranding\\SkateboardBuilder\\Domain\\Graphic\\PrintSettings;\n"
			. "\$class = new \\ReflectionClass( PrintSettings::class );\n"
			. "\$class->get" . "Constructor()?->invoke( \$settings, array() );\n"
			. "\$class->get" . "Method( 'typed' )->invokeArgs( null, array() );\n"
			. "\$other->get" . "Constructor()->invoke( \$thing );\n"
		);
		self::assertStringContainsString( 'a reflected call of Domain\\Graphic\\PrintSettings::__construct', $said );
		self::assertStringContainsString( 'a reflected call of Domain\\Graphic\\PrintSettings::typed', $said );
		self::assertStringContainsString( 'a reflected call of $other::__construct', $said, 'a class the scanner cannot name is listed' );
	}

	public function test_a_public_method_called_through_reflection_passes(): void {
		$said = self::scanned(
			"<?php\nnamespace X;\nuse CreativeBranding\\SkateboardBuilder\\Domain\\Graphic\\PrintSettings;\n"
			. "\$class = new \\ReflectionClass( PrintSettings::class );\n"
			. "\$class->get" . "Method( 'dpi' )->invoke( \$settings );\n"
			. "\$outside = new \\ReflectionClass( \\ArrayObject::class );\n"
			. "\$outside->get" . "Constructor()->invoke( \$object );\n"
		);
		self::assertSame( '', $said );
	}
}
