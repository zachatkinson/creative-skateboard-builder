<?php
/**
 * The state route's settings, as the shop set them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\RouteSettings;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The route's terms read from the shop's settings' own store, not through the domain's build terms, which hold none of
 * them from 1.15.0 (D-4120, D-4240). Settings that cannot answer for the route, 1.14.0's object in the request that
 * replaces the files, read as the defaults for that request. A class of its own, as `RouteTerms` is an earlier
 * release's (D-1351).
 *
 * @since 1.15.0
 */
final class ShopRoute {

	/**
	 * The route's terms the shop's settings hold.
	 *
	 * @since 1.15.0
	 *
	 * @param ShopSettings $settings The shop's settings.
	 */
	public static function of( ShopSettings $settings ): RouteTerms {
		return RouteTerms::read( $settings instanceof RouteSettings ? $settings->route() : null );
	}
}
