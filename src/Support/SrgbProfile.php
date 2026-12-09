<?php
/**
 * The sRGB ICC profile the plugin ships.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The sRGB profile a graphic's pixels are turned to before its own profile is stripped (spec review S4, D-2237):
 * `data/sRGB-v4.icc`, Clinton Ingram's Compact ICC Profiles `sRGB-v4.icc` (CC0 1.0, `licenses/compact-icc-profiles.txt`),
 * 480 bytes, as Zach chose. Through ImageMagick it turns a Display P3 colour to within a hundredth of a per cent of what
 * the sRGB profile macOS ships gives.
 *
 * @since 1.9.0
 */
final class SrgbProfile {

	/**
	 * The file, from the plugin's folder.
	 *
	 * @since 1.9.0
	 */
	public const string FILE = 'data/sRGB-v4.icc';

	/**
	 * The profile's bytes, or null where the file is not there to read.
	 *
	 * @since 1.9.0
	 * @since 1.10.0 Read from the path `cbuild_srgb_profile` gives (D-2733).
	 */
	public static function bytes(): ?string {
		$shipped = CBUILD_PATH . self::FILE;
		/**
		 * Filters the path of the sRGB profile a shopper's graphic and its print file are turned into and carry. A path
		 * that can't be read refuses a graphic with a profile of its own, as a missing file does; an answer that is not
		 * a string keeps the shipped one.
		 *
		 * @since 1.10.0
		 *
		 * @param string $path The shipped profile's path, `data/sRGB-v4.icc` in the plugin's folder.
		 */
		$path = apply_filters( 'cbuild_srgb_profile', $shipped );
		$path = is_string( $path ) ? $path : $shipped;
		if ( ! is_readable( $path ) ) {
			return null;
		}
		$bytes = LocalDisk::open()->get_contents( $path );
		return is_string( $bytes ) && '' !== $bytes ? $bytes : null;
	}
}
