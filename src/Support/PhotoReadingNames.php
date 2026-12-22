<?php
/**
 * The names a photo's readings are kept under.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one home of a photo reading's transient names (the 1.13.0 whole read's W5-4, D-3911): `Adapter\PhotoReading`
 * keeps and reads its answers under them, and `Install\Uninstaller` deletes them by the photo under a persistent object
 * cache (D-2071). The adapter's two private builders had already replaced five copies (COH-B5-12, D-2338); the uninstall
 * kept its own. A class of its own, as `PhotoReadings` shipped in 1.8.0 and gains no static method (D-1351).
 * `uninstall.php` loads this file on PHP 7.4 too, so it holds no typed constant (gate 39).
 *
 * @since 1.13.0
 */
final class PhotoReadingNames {

	/**
	 * The name the answer is kept under for 30 days, with the file and its time: `cbuild_<kind><ID>`.
	 *
	 * @since 1.13.0
	 *
	 * @param string $kind       What is read, one of `PhotoReadings::all()`.
	 * @param int    $attachment The photo's attachment ID.
	 */
	public static function kept( string $kind, int $attachment ): string {
		return Options::TRANSIENT_PREFIX . $kind . $attachment;
	}

	/**
	 * The name the whole answer is kept under for the hour, with the photo's address: `cbuild_<kind>seen_<ID>`.
	 *
	 * @since 1.13.0
	 *
	 * @param string $kind       What is read, one of `PhotoReadings::all()`.
	 * @param int    $attachment The photo's attachment ID.
	 */
	public static function seen( string $kind, int $attachment ): string {
		return Options::TRANSIENT_PREFIX . $kind . 'seen_' . $attachment;
	}
}
