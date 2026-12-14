<?php
/**
 * `cbuild_settings` as it is stored, and some of its keys written over it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PluginException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The shop's settings, the graphics', the printing's and the shop's defaults each keep some keys of the one option,
 * and each saved its own by reading the option, laying its keys over the rest and writing the whole: the same three
 * lines in each adapter (the cohesion review's P-18, D-3025). Here once. A class of its own, as `SettingsOption`,
 * which 1.9.0 shipped, gains no method (D-1351).
 *
 * @since 1.10.0
 */
final class StoredSettings {

	/**
	 * The option, as an array: empty where it is not stored or is no array.
	 *
	 * @since 1.10.0
	 *
	 * @return array<mixed>
	 */
	public static function read(): array {
		$stored = get_option( Options::SETTINGS, array() );
		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Store these keys over the option's others, which stay as they are, once `schema/settings.json` passes the whole.
	 *
	 * @since 1.10.0
	 *
	 * @param array<mixed> $values The keys to store, with their values.
	 * @throws PluginException When the schema refuses the settings.
	 */
	public static function over( array $values ): void {
		SettingsOption::write( $values + self::read() );
	}
}
