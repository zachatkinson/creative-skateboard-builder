<?php
/**
 * The shop's settings option, written once the schema has checked it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PluginException;
use CreativeBranding\SkateboardBuilder\Support\SchemaFile;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Writes `cbuild_settings` whole, after schema/settings.json passes it: the one place the shop settings' and the
 * graphics' settings are stored, so both are checked alike (D-2113).
 *
 * @since 1.9.0
 */
final class SettingsOption {

	/**
	 * Checks the settings against the schema, then stores them.
	 *
	 * @since 1.9.0
	 *
	 * @param array<mixed> $stored Every setting, as the option holds them.
	 * @throws PluginException When the schema refuses the settings.
	 */
	public static function write( array $stored ): void {
		$schema = SchemaFile::read( 'settings.json' );
		$valid  = null === $schema ? false : rest_validate_value_from_schema( $stored, $schema, Options::SETTINGS );
		if ( true !== $valid ) {
			throw new PluginException( esc_html( 'The settings do not match schema/settings.json' . ( is_wp_error( $valid ) ? ': ' . $valid->get_error_message() : '.' ) ) );
		}
		update_option( Options::SETTINGS, $stored );
	}
}
