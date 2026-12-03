<?php
/**
 * A script's build, as the build wrote it beside the script.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the `.asset.php` file the build writes beside each of the plugin's scripts: what WordPress loads before the
 * script and the version that busts its cache. One reader for the admin kit's screens, Part specs and the cart (the
 * cohesion review's C-35, D-1236).
 *
 * @since 1.7.0 From `Assets` (1.5.0).
 */
final class BuiltScript {

	/**
	 * A script's build, or null for a checkout that never built it.
	 *
	 * @since 1.7.0
	 *
	 * @param string $built The script's path in the plugin's folder, without its extension: one the plugin names.
	 * @param string $dir   The plugin's folder, with a trailing slash.
	 * @return array{path: string, dependencies: list<non-empty-string>, version: string|false}|null
	 */
	public static function read( string $built, string $dir ): ?array {
		$asset = $dir . $built . '.asset.php';
		if ( ! is_readable( $asset ) ) {
			return null;
		}
		$asset_file   = require $asset; // phpcs:ignore WordPressVIPMinimum.Files.IncludingFile.UsingVariable -- the build's own file: the plugin's folder and a script the plugin names.
		$dependencies = is_array( $asset_file ) && isset( $asset_file['dependencies'] ) && is_array( $asset_file['dependencies'] ) ? array_values( array_filter( $asset_file['dependencies'], static fn( mixed $handle ): bool => is_string( $handle ) && '' !== $handle ) ) : array();
		$version      = is_array( $asset_file ) && isset( $asset_file['version'] ) && is_string( $asset_file['version'] ) ? $asset_file['version'] : false;
		return array(
			'path'         => $built,
			'dependencies' => $dependencies,
			'version'      => $version,
		);
	}

	/**
	 * A built script's dependencies with those the page needs of it besides, each once: the build's own first.
	 *
	 * @since 1.7.0
	 *
	 * @param array{dependencies: list<non-empty-string>} $built The build.
	 * @param list<non-empty-string>                      $more  The handles the page needs too.
	 * @return list<non-empty-string>
	 */
	public static function needs( array $built, array $more ): array {
		return array_values( array_unique( array_merge( $built['dependencies'], $more ) ) );
	}
}
