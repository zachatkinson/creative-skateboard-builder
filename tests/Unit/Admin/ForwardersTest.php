<?php
/**
 * This release's admin calls past the forwarders 1.12.0 still reaches.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 release audit's ADM-13 (D-3899): `Capability::held()` and `PartSpecs\Refusals` only forward, to
 * `StaffCapability` and `PartRefusals`. 1.12.0 reached them; from 1.13.0 the admin calls the homes themselves, but
 * 1.13.0's container still lists them (`services.json`), so they wait for 1.15.0. `ImportScreen`, the last caller,
 * moved in wave 2 (D-3981).
 */
final class ForwardersTest extends TestCase {

	// The 1.14.0 audit's TUNIT-11: a call written with its namespace counts too, and a caller anywhere in the plugin,
	// since 1.15.0's removal breaks any.
	public function test_the_plugin_calls_no_forwarder_1_15_0_removes(): void {
		$calling = array();
		foreach ( array_merge( SourceCode::files(), SourceCode::files( 'templates' ) ) as $file ) {
			if ( in_array( $file, array( 'src/Admin/Capability.php', 'src/Admin/PartSpecs/Refusals.php' ), true ) ) {
				continue;
			}
			$code = SourceCode::code( $file );
			foreach ( array( 'Capability::held(', 'Refusals::keep(', 'Refusals::taken(' ) as $forwarded ) {
				if ( self::calls( $code, $forwarded ) ) {
					$calling[] = $file . ': ' . $forwarded;
				}
			}
		}
		self::assertSame( array(), $calling );
	}

	public function test_a_call_written_with_its_namespace_is_a_call(): void {
		self::assertTrue( self::calls( 'Admin\\Capability::held( $user )', 'Capability::held(' ) );
		self::assertTrue( self::calls( '\\CreativeBranding\\SkateboardBuilder\\Admin\\Capability::held( $user )', 'Capability::held(' ) );
		self::assertFalse( self::calls( 'StaffCapability::held( $user )', 'Capability::held(' ) );
	}

	/**
	 * Whether code calls a forwarder, by its name or with its namespace, and not a class whose name ends with it.
	 *
	 * @param string $code      The code.
	 * @param string $forwarded The call, as `Class::method(`.
	 */
	private static function calls( string $code, string $forwarded ): bool {
		return 1 === preg_match( '/(?<![A-Za-z_])' . preg_quote( $forwarded, '/' ) . '/', $code );
	}
}
