<?php
/**
 * An ICC profile written into a PNG or a JPEG.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The print file carries the sRGB profile 1.9.0 ships (`data/sRGB-v4.icc`, D-2237), so a print service reads its
 * colours as sRGB and turns them with its own press profile (sRGB only, D-2491, D-2503). GD writes no profile and has
 * no call to add one, so the profile is written into the file's bytes as each format holds one: a PNG's in an `iCCP`
 * chunk straight after its header, the colour chunks GD might have written left out, as a PNG holds one colour space
 * (PNG specification, 11.3.3); a JPEG's in one `APP2` segment, `ICC_PROFILE` its first of one, after the start and the
 * JFIF header (ICC.1:2022, annex B.4).
 *
 * @since 1.10.0
 */
final class EmbeddedProfile {

	/**
	 * A PNG's first eight bytes.
	 */
	private const string PNG = "\x89PNG\r\n\x1a\n";

	/**
	 * A PNG's header chunk with its length, type and CRC: 13 bytes of data and 12 round them.
	 */
	private const int HEADER = 25;

	/**
	 * The colour chunks the profile replaces.
	 */
	private const array COLOURS = array( 'iCCP', 'sRGB', 'gAMA', 'cHRM' );

	/**
	 * A JPEG's start of image.
	 */
	private const string JPEG = "\xFF\xD8";

	/**
	 * The most a JPEG segment holds after its marker: its two length bytes count in it.
	 */
	private const int SEGMENT = 65535;

	/**
	 * The name an ICC profile's segment starts with, then its number and the count, one of one.
	 */
	private const string APP2 = "ICC_PROFILE\0\x01\x01";

	/**
	 * A print file of either type with the profile in it, as each library's sheet ends (COH-P's P-14, D-2985).
	 *
	 * @since 1.10.0
	 *
	 * @param string $made    The file's bytes.
	 * @param string $type    `jpeg`, or anything else for a PNG.
	 * @param string $profile The ICC profile's bytes.
	 */
	public static function in( string $made, string $type, string $profile ): ?string {
		return 'jpeg' === $type ? self::jpeg( $made, $profile ) : self::png( $made, $profile );
	}

	/**
	 * A PNG with the profile in an `iCCP` chunk after its header, or null where it is not a PNG or there is no profile.
	 *
	 * @since 1.10.0
	 *
	 * @param string $png     The PNG's bytes.
	 * @param string $profile The ICC profile's bytes.
	 */
	public static function png( string $png, string $profile ): ?string {
		$start = strlen( self::PNG );
		$end   = strlen( $png );
		if ( '' === $profile || ! str_starts_with( $png, self::PNG ) || 'IHDR' !== substr( $png, $start + 4, 4 ) || $end < $start + self::HEADER ) {
			return null;
		}
		$rest = '';
		for ( $at = $start + self::HEADER; $at + 12 <= $end; ) {
			$chunk = 12 + self::number( substr( $png, $at, 4 ) );
			if ( ! in_array( substr( $png, $at + 4, 4 ), self::COLOURS, true ) ) {
				$rest .= substr( $png, $at, $chunk );
			}
			$at += $chunk;
		}
		$data = "sRGB\0\0" . gzcompress( $profile );
		return substr( $png, 0, $start + self::HEADER ) . pack( 'N', strlen( $data ) ) . 'iCCP' . $data . pack( 'N', crc32( 'iCCP' . $data ) ) . $rest;
	}

	/**
	 * A JPEG with the profile in an `APP2` segment after its start and its JFIF header, or null where it is not a
	 * JPEG, there is no profile, or the profile is more than one segment holds.
	 *
	 * @since 1.10.0
	 *
	 * @param string $jpeg    The JPEG's bytes.
	 * @param string $profile The ICC profile's bytes.
	 */
	public static function jpeg( string $jpeg, string $profile ): ?string {
		$segment = self::APP2 . $profile;
		if ( '' === $profile || ! str_starts_with( $jpeg, self::JPEG ) || strlen( $jpeg ) < 4 || strlen( $segment ) + 2 > self::SEGMENT ) {
			return null;
		}
		$at = strlen( self::JPEG );
		if ( "\xFF\xE0" === substr( $jpeg, $at, 2 ) ) {
			$at += 2 + self::number( substr( $jpeg, $at + 2, 2 ) );
		}
		return substr( $jpeg, 0, $at ) . "\xFF\xE2" . pack( 'n', strlen( $segment ) + 2 ) . $segment . substr( $jpeg, $at );
	}

	/**
	 * A length as a PNG or JPEG writes it, its bytes highest first.
	 *
	 * @param string $bytes The bytes.
	 */
	private static function number( string $bytes ): int {
		$number = 0;
		foreach ( str_split( $bytes ) as $byte ) {
			$number = $number * 256 + ord( $byte );
		}
		return $number;
	}
}
