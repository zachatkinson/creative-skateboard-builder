<?php
/**
 * A folder's entries whose names start a given way.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * In place of `glob()` on a path under the uploads folder (the release audit's SEC-11 and ALL-E8, D-2836): `glob()`
 * reads `[`, `*` and `?` anywhere in its pattern, the folder's own path among it, so under an uploads path that holds
 * one, as `/srv/sites/shop [old]/`, nothing matched: old renditions stayed, the composed pictures' folder was never
 * pruned and a graphic's print files were not found. The folder is listed and each name compared as text.
 *
 * @since 1.10.0
 */
final class FolderFiles {

	/**
	 * The paths of a folder's entries whose names start with a prefix, in name order as `glob()` gave them; none where
	 * the folder can't be listed. An empty prefix gives every entry.
	 *
	 * @since 1.10.0
	 *
	 * @param string $folder The folder, with no slash at its end.
	 * @param string $prefix What each name starts with.
	 * @return list<string>
	 */
	public static function starting( string $folder, string $prefix ): array {
		$names = is_dir( $folder ) ? scandir( $folder ) : false;
		$paths = array();
		foreach ( false === $names ? array() : $names as $name ) {
			if ( '.' !== $name && '..' !== $name && str_starts_with( $name, $prefix ) ) {
				$paths[] = $folder . '/' . $name;
			}
		}
		return $paths;
	}
}
