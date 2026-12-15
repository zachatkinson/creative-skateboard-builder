<?php
/**
 * The free space on the disk that holds the uploads folder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\DiskSpace;
use CreativeBranding\SkateboardBuilder\Support\Quietly;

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
		$reader = $this->reader;
		if ( ! is_string( $folder ) || '' === $folder || ! is_callable( $reader ) ) {
			return null;
		}
		// An open_basedir warning is kept off the page, and the answer, false, says enough.
		$free = Quietly::run( static fn(): mixed => call_user_func( $reader, $folder ) );
		return is_float( $free ) || is_int( $free ) ? max( 0, (int) $free ) : null;
	}
}
