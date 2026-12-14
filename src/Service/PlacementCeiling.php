<?php
/**
 * The most placements, or graphic reads, an address may send in a minute.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\ShopSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The placement route's ceiling a minute: `PlacementRate::TIMES` the shop's rate limit, never fewer than
 * `PlacementRate::LEAST`. `PlacementRate` counts placements against it and `GraphicReadRate` image reads; each worked
 * it out for itself (the 1.11.0 audit's ALL-C-1, D-3330). A class of its own, as both are older than 1.11.0 (D-1351).
 *
 * @since 1.11.0
 */
final class PlacementCeiling {

	/**
	 * The most a minute under the shop's settings.
	 *
	 * @since 1.11.0
	 *
	 * @param ShopSettings $settings The shop's settings, for the rate limit.
	 */
	public static function of( ShopSettings $settings ): int {
		return max( PlacementRate::LEAST, PlacementRate::TIMES * RouteTerms::read( $settings->terms()->toArray() )->rateLimit );
	}
}
