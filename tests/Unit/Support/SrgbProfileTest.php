<?php
/**
 * SrgbProfile.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Support\SrgbProfile;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * Spec review S4 (D-2237): the profile a graphic is turned to is a well-formed ICC v2 sRGB display profile. Its bytes
 * are the ones checked against macOS's own sRGB profile through ImageMagick (D-2237); the checksum holds them.
 */
#[CoversClass( SrgbProfile::class )]
final class SrgbProfileTest extends TestCase {

	public function test_its_bytes_are_the_ones_checked_against_the_systems_srgb(): void {
		$bytes = SrgbProfile::bytes();
		self::assertSame( 2512, strlen( $bytes ) );
		self::assertSame( '8a38b2da8ac5c2d1207d8b6a4aa84ee3', md5( $bytes ) );
	}

	public function test_its_header_is_a_version_2_display_profile_from_rgb_to_xyz_under_d50(): void {
		$bytes = SrgbProfile::bytes();
		self::assertSame( strlen( $bytes ), self::number( $bytes, 0 ), 'its size' );
		self::assertSame( 0x02100000, self::number( $bytes, 8 ) );
		self::assertSame( 'mntrRGB XYZ ', substr( $bytes, 12, 12 ) );
		self::assertSame( 'acsp', substr( $bytes, 36, 4 ) );
		self::assertSame( array( 63190, 65536, 54061 ), array( self::number( $bytes, 68 ), self::number( $bytes, 72 ), self::number( $bytes, 76 ) ), 'D50' );
	}

	public function test_it_has_the_nine_tags_and_one_curve_for_the_three_channels(): void {
		$bytes = SrgbProfile::bytes();
		$tags  = array();
		for ( $tag = 0; $tag < self::number( $bytes, 128 ); ++$tag ) {
			$at                                   = 132 + 12 * $tag;
			$tags[ substr( $bytes, $at, 4 ) ] = array( self::number( $bytes, $at + 4 ), self::number( $bytes, $at + 8 ) );
		}
		self::assertSame( array( 'desc', 'cprt', 'wtpt', 'rXYZ', 'gXYZ', 'bXYZ', 'rTRC', 'gTRC', 'bTRC' ), array_keys( $tags ) );
		self::assertSame( $tags['rTRC'], $tags['gTRC'] );
		self::assertSame( $tags['rTRC'], $tags['bTRC'] );
		foreach ( $tags as $signature => list( $offset, $size ) ) {
			self::assertSame( 0, $offset % 4, $signature . ' starts on a four-byte boundary' );
			self::assertLessThanOrEqual( strlen( $bytes ), $offset + $size, $signature );
		}
		self::assertSame( "XYZ \0\0\0\0", substr( $bytes, $tags['rXYZ'][0], 8 ) );
		self::assertSame( array( 28579, 14582, 913 ), array( self::number( $bytes, $tags['rXYZ'][0] + 8 ), self::number( $bytes, $tags['rXYZ'][0] + 12 ), self::number( $bytes, $tags['rXYZ'][0] + 16 ) ), 'red, adapted to D50' );
		$curve = $tags['rTRC'][0];
		self::assertSame( 'curv', substr( $bytes, $curve, 4 ) );
		self::assertSame( 1024, self::number( $bytes, $curve + 8 ) );
		self::assertSame( array( 0, 65535 ), array( self::point( $bytes, $curve, 0 ), self::point( $bytes, $curve, 1023 ) ) );
		self::assertSame( (int) round( 65535 * ( ( 512 / 1023 + 0.055 ) / 1.055 ) ** 2.4 ), self::point( $bytes, $curve, 512 ), 'the curve past its straight start' );
		self::assertSame( (int) round( 65535 * ( 10 / 1023 ) / 12.92 ), self::point( $bytes, $curve, 10 ), 'its straight start' );
		self::assertSame( "desc\0\0\0\0" . pack( 'N', 5 ) . "sRGB\0", substr( $bytes, $tags['desc'][0], 17 ) );
	}

	/**
	 * A big-endian 32-bit number.
	 *
	 * @param string $bytes The profile.
	 * @param int    $at    Where it starts.
	 */
	private static function number( string $bytes, int $at ): int {
		return (int) unpack( 'N', $bytes, $at )[1];
	}

	/**
	 * A point of a curve.
	 *
	 * @param string $bytes The profile.
	 * @param int    $curve Where the curve's tag starts.
	 * @param int    $point Which point.
	 */
	private static function point( string $bytes, int $curve, int $point ): int {
		return (int) unpack( 'n', $bytes, $curve + 12 + 2 * $point )[1];
	}
}
