<?php
/**
 * The network's sites the plugin runs on.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Privacy;

use Closure;
use CreativeBranding\SkateboardBuilder\Install\Sites;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An account deleted from the network is forgotten on each site whose schema the plugin installed, and only there:
 * the saved builds' and the graphics' handlers walk the same sites by this one rule (the release audit's COH-2, D-2289).
 *
 * @since 1.9.0
 */
final class RunningSites {

	/**
	 * Do the work on each site the plugin runs on.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): void $work The work, run inside each site.
	 */
	public static function each( Closure $work ): void {
		Sites::each(
			static function () use ( $work ): void {
				if ( false !== get_option( Options::DB_VERSION ) ) {
					$work();
				}
			}
		);
	}
}
