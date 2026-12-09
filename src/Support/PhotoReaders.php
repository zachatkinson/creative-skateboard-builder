<?php
/**
 * Which version of each photo reader made a kept reading.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each kind of photo reading (`PhotoReadings`) has a reader, and each reader a version, kept with each of its readings.
 * The version moves when the reader reads a photo differently: a reading an older reader kept counts as none, so it is
 * read again on the next request or save, not when its month runs out (#259, D-2191). 1.8.0 kept no version, so its
 * readings are each reader's first. A class of its own, as 1.8.0's classes take no new member (D-1351).
 *
 * @since 1.9.0
 */
final class PhotoReaders {

	/**
	 * Each kind's reader's version, where it is past the first: from 1.9.0 the colour reader reads a part's body by its
	 * hue and where it is lit (#255, D-2190), and the wheel face reader, which the pack split reads each cell with,
	 * reads a pale wheel, a cut-out and a wheel over its shadow (#266, D-2195).
	 */
	private const array VERSIONS = array(
		PhotoReadings::WHEEL_FACE  => 2,
		PhotoReadings::PACK_SPLIT  => 2,
		PhotoReadings::PART_COLOUR => 2,
	);

	/**
	 * The version of a kind's reader: 1 for the first, as 1.8.0 kept them, and for a kind not listed.
	 *
	 * @since 1.9.0
	 *
	 * @param string $kind The kind, as `PhotoReadings::all()` lists them.
	 */
	public static function version( string $kind ): int {
		return self::VERSIONS[ $kind ] ?? 1;
	}
}
