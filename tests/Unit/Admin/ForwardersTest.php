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
 * `StaffCapability` and `PartRefusals`. 1.12.0 reaches them, so they stay this release; this release calls the homes
 * themselves, so 1.14.0 can remove the forwarders.
 */
final class ForwardersTest extends TestCase {

	public function test_the_admin_calls_no_forwarder_1_14_0_removes(): void {
		$calling = array();
		foreach ( array( 'Capability::held(', 'Refusals::keep(', 'Refusals::taken(' ) as $forwarded ) {
			foreach ( SourceCode::holding( $forwarded ) as $path ) {
				$code = SourceCode::code( 'src/' . $path );
				if ( 1 === preg_match( '/(?<![A-Za-z\\\\])' . preg_quote( $forwarded, '/' ) . '/', $code ) && ! in_array( $path, array( 'Admin/Capability.php', 'Admin/PartSpecs/Refusals.php' ), true ) && str_starts_with( $path, 'Admin/' ) ) {
					$calling[] = $path . ': ' . $forwarded;
				}
			}
		}
		self::assertSame( array( 'Admin/ImportScreen.php: Capability::held(' ), $calling, 'ImportScreen is another fix lane\'s this release; it moves when that lane lands' );
	}
}
