<?php
/**
 * The words that make the network's must-use file the plugin's.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The mark `NetworkFile::content()` writes in the file's description and `NetworkFile::remove()` looks for before it
 * deletes the file (the 1.13.0 whole read's W5-7, D-3912). Frozen: every release since 0.8.0 wrote it, and the uninstall
 * must find it in a file any of them wrote, so it is never reworded; `tests/Fixtures/network-file.php.txt` pins the
 * file's text. A class of its own, as `NetworkFile` shipped in 0.8.0 and gains no constant (D-1351). `uninstall.php`
 * loads this file on PHP 7.4 too, so the constant is untyped (gate 39).
 *
 * @since 1.13.0
 */
final class NetworkFileMark {

	/**
	 * The mark. Never reworded.
	 *
	 * @since 1.13.0
	 */
	public const TEXT = 'Written by Creative Skateboard Builder';
}
