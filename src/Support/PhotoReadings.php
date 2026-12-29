<?php
/**
 * What a part's photo is read for: the start of each kind's names, which `PhotoReadingNames` builds (D-3911).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each kind of photo reading is the start of its transients' names after `Options::TRANSIENT_PREFIX`. The names
 * themselves, `cbuild_<kind><attachment ID>` and `cbuild_<kind>seen_<attachment ID>` for the hour (D-2012), are
 * `PhotoReadingNames`' job (D-3911), which the adapter and uninstall ask (D-2071).
 *
 * @since 1.8.0
 */
final class PhotoReadings {

	/**
	 * A wheel's face.
	 *
	 * @since 1.8.0
	 */
	public const WHEEL_FACE = 'wheel_face_';

	/**
	 * A pack's photo split into four faces.
	 *
	 * @since 1.8.0
	 */
	public const PACK_SPLIT = 'pack_split_';

	/**
	 * A part's colour.
	 *
	 * @since 1.8.0
	 */
	public const PART_COLOUR = 'part_colour_';

	/**
	 * Every kind.
	 *
	 * @since 1.8.0
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		return array( self::WHEEL_FACE, self::PACK_SPLIT, self::PART_COLOUR );
	}
}
