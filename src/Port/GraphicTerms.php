<?php
/**
 * The shop's limits and retention for shoppers' graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSettings;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Read from the plugin's settings, and for the limits from `cbuild_graphic_limits` too (spec: Your own graphic).
 *
 * @since 1.9.0
 */
interface GraphicTerms {

	/**
	 * The types, bytes, pixels and per-session count.
	 *
	 * @since 1.9.0
	 */
	public function limits(): UploadLimits;

	/**
	 * The same limits without the pixels GD's memory has room for, which takes the image editor's choice to work out:
	 * for words that name no pixels, as the editor's (PERF-5, D-2292).
	 *
	 * @since 1.9.0
	 */
	public function shown(): UploadLimits;

	/**
	 * How long graphics are kept.
	 *
	 * @since 1.9.0
	 */
	public function retention(): GraphicRetention;

	/**
	 * The seven settings as stored, unfiltered, for the settings screen.
	 *
	 * @since 1.9.0
	 */
	public function settings(): GraphicSettings;

	/**
	 * Store the seven settings beside the shop's others.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicSettings $settings The settings.
	 */
	public function save( GraphicSettings $settings ): void;
}
