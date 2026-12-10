<?php
/**
 * SrgbProfile.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Support\SrgbFile;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * Spec review S4 (D-2237): the profile the plugin ships and reads is Compact ICC Profiles' `sRGB-v4.icc` at commit
 * bdd84663061bc4ae95ca70decff54f581e27f702, byte for byte (git blob d9f3c055bd4d7573124090569e1b9533932214eb).
 */
final class SrgbProfileTest extends IntegrationTestCase {

	public function test_the_shipped_profile_is_upstreams_srgb_v4_byte_for_byte(): void {
		$bytes = ( new SrgbFile() )->bytes();
		self::assertIsString( $bytes );
		self::assertSame( 480, strlen( $bytes ) );
		self::assertSame( 'c56e1685d888f5edb92fe07f2750f387f8fe8e91b32ff8fb0b56bfbbb9458353', hash( 'sha256', $bytes ) );
		self::assertSame( 'acsp', substr( $bytes, 36, 4 ) );
		self::assertSame( 'mntrRGB XYZ ', substr( $bytes, 12, 12 ), 'a display profile from RGB' );
	}
}
