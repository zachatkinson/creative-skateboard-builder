<?php
/**
 * A folder of the plugin's in the uploads folder.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says where one of the plugin's folders under WordPress's uploads folder is, on disk and as a URL (C-106).
 *
 * @since 1.7.0
 */
final class UploadsFolder {

	/**
	 * The folder, on disk and as a URL, or null when the uploads folder is not known.
	 *
	 * @since 1.7.0
	 *
	 * @param string $folder The folder, from the uploads folder.
	 * @return array{dir: string, url: string}|null
	 */
	public static function of( string $folder ): ?array {
		$uploads = wp_get_upload_dir();
		if ( ! is_string( $uploads['basedir'] ?? null ) || '' === $uploads['basedir'] || ! is_string( $uploads['baseurl'] ?? null ) ) {
			return null;
		}
		return array(
			'dir' => $uploads['basedir'] . '/' . $folder,
			'url' => $uploads['baseurl'] . '/' . $folder,
		);
	}
}
