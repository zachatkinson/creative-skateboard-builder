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
	 * How many of a file's first bytes say where its profile goes: a PNG's signature and header, which a JPEG's start
	 * and its JFIF header's length are well inside.
	 *
	 * @since 1.10.0
	 */
	public const int START = 33;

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
	 * Where the profile goes in a file of either type and the bytes that hold it there, a PNG's chunk or a JPEG's
	 * segment, read from the file's first `START` bytes or more; null where they are not the type's or there is no
	 * profile. `ProfiledFile` puts them into a file on the disk, which is then never held whole in PHP (PERF-1, D-3051).
	 *
	 * @since 1.10.0
	 *
	 * @param string $start   The file's first bytes, `START` of them or more.
	 * @param string $type    `jpeg`, or anything else for a PNG.
	 * @param string $profile The ICC profile's bytes.
	 * @return array{0: int, 1: string}|null The offset, and the bytes to put there.
	 */
	public static function piece( string $start, string $type, string $profile ): ?array {
		return 'jpeg' === $type ? self::segment( $start, $profile ) : self::chunk( $start, $profile );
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
		$piece = self::chunk( $png, $profile );
		if ( null === $piece ) {
			return null;
		}
		$end  = strlen( $png );
		$rest = '';
		for ( $at = $piece[0]; $at + 12 <= $end; ) {
			$chunk = 12 + self::number( substr( $png, $at, 4 ) );
			if ( ! in_array( substr( $png, $at + 4, 4 ), self::COLOURS, true ) ) {
				$rest .= substr( $png, $at, $chunk );
			}
			$at += $chunk;
		}
		return substr( $png, 0, $piece[0] ) . $piece[1] . $rest;
	}

	/**
	 * A PNG's `iCCP` chunk and the offset after its header, or null where it is not a PNG or there is no profile.
	 *
	 * @param string $png     The PNG's bytes, its signature and header at least.
	 * @param string $profile The ICC profile's bytes.
	 * @return array{0: int, 1: string}|null
	 */
	private static function chunk( string $png, string $profile ): ?array {
		$start = strlen( self::PNG );
		if ( '' === $profile || ! str_starts_with( $png, self::PNG ) || 'IHDR' !== substr( $png, $start + 4, 4 ) || strlen( $png ) < $start + self::HEADER ) {
			return null;
		}
		$data = "sRGB\0\0" . gzcompress( $profile );
		return array( $start + self::HEADER, pack( 'N', strlen( $data ) ) . 'iCCP' . $data . pack( 'N', crc32( 'iCCP' . $data ) ) );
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
		$piece = self::segment( $jpeg, $profile );
		return null === $piece ? null : substr( $jpeg, 0, $piece[0] ) . $piece[1] . substr( $jpeg, $piece[0] );
	}

	/**
	 * A JPEG's `APP2` segment and the offset after its start and its JFIF header, or null where it is not a JPEG,
	 * there is no profile, or the profile is more than one segment holds.
	 *
	 * @param string $jpeg    The JPEG's bytes, its start and its JFIF header's length at least.
	 * @param string $profile The ICC profile's bytes.
	 * @return array{0: int, 1: string}|null
	 */
	private static function segment( string $jpeg, string $profile ): ?array {
		$segment = self::APP2 . $profile;
		if ( '' === $profile || ! str_starts_with( $jpeg, self::JPEG ) || strlen( $jpeg ) < 4 || strlen( $segment ) + 2 > self::SEGMENT ) {
			return null;
		}
		$at = strlen( self::JPEG );
		if ( "\xFF\xE0" === substr( $jpeg, $at, 2 ) ) {
			$at += 2 + self::number( substr( $jpeg, $at + 2, 2 ) );
		}
		return array( $at, "\xFF\xE2" . pack( 'n', strlen( $segment ) + 2 ) . $segment );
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
