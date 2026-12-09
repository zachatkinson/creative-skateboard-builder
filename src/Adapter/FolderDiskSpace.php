<?php
/**
 * The free space on the disk that holds the uploads folder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\DiskSpace;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read as WordPress reads it for updates, `function_exists( 'disk_free_space' ) ? @disk_free_space( … ) : false`
 * (`wp-admin/includes/class-wp-site-health.php:1852`), on the uploads folder, which holds the graphics' folder and
 * is there before it (D-2548). Since PHP 8 a function `disable_functions` names does not exist, so `function_exists()`
 * sees it; a host's open_basedir that leaves the folder out makes it answer false, with a warning kept off the page.
 *
 * @since 1.10.0
 */
final class FolderDiskSpace implements DiskSpace {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param string $reader The function that reads it: `disk_free_space`, or a test's own.
	 */
	public function __construct( private string $reader = 'disk_free_space' ) {}

	/**
	 * The free bytes, or null.
	 *
	 * @since 1.10.0
	 */
	public function free(): ?int {
		$folder = wp_get_upload_dir()['basedir'] ?? null;
		if ( ! is_string( $folder ) || '' === $folder || ! function_exists( $this->reader ) ) {
			return null;
		}
		// Core silences it with `@`, which the plugin's ruleset forbids: a handler held for the one read keeps an
		// open_basedir warning off the page, and the answer, false, says enough.
		set_error_handler( static fn(): bool => true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Held for one read, and put back below.
		try {
			$free = call_user_func( $this->reader, $folder );
		} finally {
			restore_error_handler();
		}
		return is_float( $free ) || is_int( $free ) ? max( 0, (int) $free ) : null;
	}
}
