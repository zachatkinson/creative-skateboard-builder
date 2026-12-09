<?php
/**
 * The memory image work has in this request.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GdMemory;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The memory limit image work runs under, as `wp_raise_memory_limit( 'image' )` sets it (wp-includes/functions.php:7970,
 * its `image_memory_limit` filter at :8023), without setting it, through `GdMemory::limit()` (PERF-1, D-2290). GD's
 * room is worked out from it (`WpGdRoom`). ImageMagick's own memory is not held to it (D-2686).
 *
 * @since 1.10.0 Until 1.9.0, part of `WpGdRoom`.
 */
final class WpImageMemory {

	/**
	 * The limit, in bytes, or -1 for none: the higher of PHP's and WordPress's for images, -1 where either has none,
	 * or PHP's own where it can't be changed.
	 *
	 * @since 1.10.0
	 */
	public static function limit(): int {
		$current = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter, read as wp_raise_memory_limit() reads it.
		$image = wp_convert_hr_to_bytes( (string) apply_filters( 'image_memory_limit', defined( 'WP_MAX_MEMORY_LIMIT' ) ? constant( 'WP_MAX_MEMORY_LIMIT' ) : '256M' ) );
		// WordPress raises nothing where PHP's limit is pinned (wp-includes/functions.php:7972-7974; PERF-1, D-2290).
		return GdMemory::limit( $current, $image, wp_is_ini_value_changeable( 'memory_limit' ) );
	}
}
