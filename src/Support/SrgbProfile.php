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
	 * The shipped profile's bytes, or null where the file is not there to read.
	 *
	 * @since 1.9.0
	 * @api 1.15.0's container lists it (`tests/Fixtures/previous-release/services.json`, PreviousContainerTest,
	 *      D-1271); 1.9.0's `GraphicImagickEditor` reached it. This release reads the profile through `SrgbFile` (D-2735).
	 */
	public static function bytes(): ?string {
		return ( new SrgbFile() )->bytes();
	}
}
