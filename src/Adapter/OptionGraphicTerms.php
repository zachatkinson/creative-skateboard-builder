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
use CreativeBranding\SkateboardBuilder\Support\SchemaFile;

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
		$limits = UploadLimits::read( get_option( Options::SETTINGS, array() ) );
		/**
		 * Filters the limits on a shopper's graphic: the types the shop takes, the most bytes a file may have, the most
		 * pixels its header may claim and how many graphics one session keeps. The types can be narrowed, never widened:
		 * only `image/jpeg` and `image/png` are read. A value out of its range keeps the shop's setting.
		 *
		 * @since 1.9.0
		 *
		 * @param array{types: list<string>, bytes: int, pixels: int, count: int} $limits The shop's limits.
		 */
		return $limits->filtered( apply_filters( 'cbuild_graphic_limits', $limits->toArray() ) );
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
		$schema = SchemaFile::read( 'settings.json' );
		$valid  = null === $schema ? false : rest_validate_value_from_schema( $stored, $schema, Options::SETTINGS );
		if ( true !== $valid ) {
			throw new PluginException( esc_html( 'The settings do not match schema/settings.json' . ( is_wp_error( $valid ) ? ': ' . $valid->get_error_message() : '.' ) ) );
		}
		update_option( Options::SETTINGS, $stored );
	}
}
