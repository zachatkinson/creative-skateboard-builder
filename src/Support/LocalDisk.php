<?php
/**
 * WordPress's direct access to the local disk.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WP_Filesystem_Direct;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Opens `WP_Filesystem_Direct`, loading its classes where WordPress has not yet, as on the front end and in a cron
 * request. The plugin writes only its own files under the uploads folder, its network file and its import's upload,
 * which a host's FTP credentials have no part in, so the direct method is the one used (the 1.6.0 audit's S4-10, D-1828).
 *
 * @since 1.7.0
 */
final class LocalDisk {

	/**
	 * WordPress's reader and writer of the local disk.
	 *
	 * @since 1.7.0
	 */
	public static function open(): WP_Filesystem_Direct {
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php';
		return new WP_Filesystem_Direct( null );
	}
}
