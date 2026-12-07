<?php
/**
 * The shop's limits and retention for shoppers' graphics, from the settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadLimits;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Support\Options;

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
}
