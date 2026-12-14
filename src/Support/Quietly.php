<?php
/**
 * One call with PHP's warnings held off the page.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Runs one call with PHP's error handler held, and puts the site's back after, whether the call answers or throws. GD
 * warns of a file it can't decode or a path it can't write and answers false as well, and a disk read outside
 * open_basedir warns and answers false; the answer says enough, and the warning would reach the page. Core silences
 * these with `@`, which the plugin's ruleset forbids. Four adapters held the handler in a copy of their own each (the
 * 1.11.0 audit's ALL-E-4, D-3413).
 *
 * @since 1.11.0
 */
final class Quietly {

	/**
	 * The call's answer, with nothing it warned of shown.
	 *
	 * @since 1.11.0
	 *
	 * @template T
	 * @param Closure(): T $work The one call.
	 * @return T
	 */
	public static function run( Closure $work ): mixed {
		set_error_handler( static fn(): bool => true ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_set_error_handler -- Held for one call, and put back below.
		try {
			return $work();
		} finally {
			restore_error_handler();
		}
	}
}
