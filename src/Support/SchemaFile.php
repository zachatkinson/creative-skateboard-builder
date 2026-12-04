<?php
/**
 * The plugin's JSON Schemas, read from schema/.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads one of the plugin's schemas, which the kits' documents and the settings are checked against with
 * `rest_validate_value_from_schema()`: one place that knows the folder and how a file is decoded (the 1.6.0 audit's
 * S4-10, D-1828).
 *
 * @since 1.7.0
 */
final class SchemaFile {

	/**
	 * A schema, as an array; null where the file is missing or is no JSON object.
	 *
	 * @since 1.7.0
	 *
	 * @param string $file Its name in schema/, such as `settings.json`.
	 * @return array<mixed>|null
	 */
	public static function read( string $file ): ?array {
		$path = CBUILD_PATH . 'schema/' . $file;
		// WordPress warns of a file that is not there; a missing schema is said as none, and its reader refuses.
		if ( ! is_readable( $path ) ) {
			return null;
		}
		$schema = wp_json_file_decode( $path, array( 'associative' => true ) );
		return is_array( $schema ) ? $schema : null;
	}
}
