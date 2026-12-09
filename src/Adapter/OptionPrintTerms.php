<?php
/**
 * The shop's settings for proving, approving and printing shoppers' graphics, from the settings option.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PluginException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read from `cbuild_settings` (docs/SETTINGS.md) and stored through `SettingsOption::write()`, which checks the whole
 * option against schema/settings.json first (D-2113).
 *
 * @since 1.10.0
 */
final class OptionPrintTerms implements PrintTerms {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function settings(): PrintSettings {
		return PrintSettings::read( get_option( Options::SETTINGS, array() ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param PrintSettings $settings The settings.
	 *
	 * @throws PluginException Where the settings would no longer match the schema.
	 */
	public function save( PrintSettings $settings ): void {
		$stored = get_option( Options::SETTINGS, array() );
		SettingsOption::write( $settings->values + ( is_array( $stored ) ? $stored : array() ) );
	}
}
