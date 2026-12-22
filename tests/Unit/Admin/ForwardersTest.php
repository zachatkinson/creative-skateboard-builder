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

	public function test_the_admin_calls_no_forwarder_1_15_0_removes(): void {
		$calling = array();
		foreach ( array( 'Capability::held(', 'Refusals::keep(', 'Refusals::taken(' ) as $forwarded ) {
			foreach ( SourceCode::holding( $forwarded ) as $path ) {
				$code = SourceCode::code( 'src/' . $path );
				if ( 1 === preg_match( '/(?<![A-Za-z\\\\])' . preg_quote( $forwarded, '/' ) . '/', $code ) && ! in_array( $path, array( 'Admin/Capability.php', 'Admin/PartSpecs/Refusals.php' ), true ) && str_starts_with( $path, 'Admin/' ) ) {
					$calling[] = $path . ': ' . $forwarded;
				}
			}
		}
		self::assertSame( array(), $calling );
	}
}
