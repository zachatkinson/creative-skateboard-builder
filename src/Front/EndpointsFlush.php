<?php
/**
 * The rewrite rules made again once the plugin's endpoints change.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Support\MyBuildsAddress;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A flush once on `init`, the first time the plugin's endpoints are not those the rules were made with (D-217,
 * D-2192), so My builds' address answers after an update with no step for the shop. A one-job class the hook calls (the
 * 1.13.0 whole read's F6-10); `SavedBuildHooks::rewrite()` stays its delegate, as 1.12.0 hooks it.
 *
 * @since 1.13.0
 */
final class EndpointsFlush {

	/**
	 * Make the rules again where the endpoints changed, and keep the endpoints they were made with.
	 *
	 * @since 1.13.0
	 */
	public static function once(): void {
		$slug = MyBuildsAddress::slug();
		if ( get_option( Options::ENDPOINTS ) !== $slug ) {
			// phpcs:ignore WordPressVIPMinimum.Functions.RestrictedFunctions.flush_rewrite_rules_flush_rewrite_rules -- Once per change of the plugin's endpoints, as WooCommerce does after its own (includes/class-wc-install.php), never on every request.
			flush_rewrite_rules( false );
			update_option( Options::ENDPOINTS, $slug, true );
		}
	}
}
