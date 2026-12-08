<?php
/**
 * The shop's limits and retention for shoppers' graphics, from the settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PluginException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read from `cbuild_settings` (docs/SETTINGS.md), the limits then given to `cbuild_graphic_limits`, which answers last
 * (docs/HOOKS.md).
 *
 * @since 1.9.0
 */
final class OptionGraphicTerms implements GraphicTerms {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 */
	public function limits(): UploadLimits {
		return $this->shown()->inMemory( WpGdRoom::pixels() );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 */
	public function shown(): UploadLimits {
		$limits = UploadLimits::read( get_option( Options::SETTINGS, array() ) );
		/**
		 * Filters the limits on a shopper's graphic: the types the shop takes, the most bytes a file may have, the most
		 * pixels its header may claim, how many graphics one shopper keeps (an account, or a visitor's session), how many
		 * one address may upload in an hour and how many no order holds the site keeps. The types can be narrowed, never widened: only `image/jpeg` and
		 * `image/png` are read. A value out of its range keeps the shop's setting. The bytes are then held to the host's
		 * upload limit, `wp_max_upload_size()` (D-2222).
		 *
		 * @since 1.9.0
		 *
		 * @param array{types: list<string>, bytes: int, pixels: int, count: int, hourly: int, site: int} $limits The shop's limits.
		 */
		// No more than the host takes in one upload, whatever the setting or the filter says (D-2222).
		return $limits->filtered( apply_filters( 'cbuild_graphic_limits', $limits->toArray() ) )->within( wp_max_upload_size() );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 */
	public function retention(): GraphicRetention {
		return GraphicRetention::read( get_option( Options::SETTINGS, array() ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 */
	public function settings(): GraphicSettings {
		return GraphicSettings::read( get_option( Options::SETTINGS, array() ) );
	}

	/**
	 * {@inheritDoc} Checked against schema/settings.json first, as `OptionShopSettings::save()` checks the rest.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicSettings $settings The settings.
	 *
	 * @throws PluginException Where the settings would no longer match the schema.
	 */
	public function save( GraphicSettings $settings ): void {
		$stored = get_option( Options::SETTINGS, array() );
		$stored = $settings->values + ( is_array( $stored ) ? $stored : array() );
		SettingsOption::write( $stored );
	}
}
