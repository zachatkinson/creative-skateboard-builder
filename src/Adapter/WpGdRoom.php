<?php
/**
 * How many pixels GD has room for in this request.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GdMemory;
use WP_Image_Editor_GD;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where WordPress would save a graphic with GD (`_wp_image_editor_choose()`, wp-includes/media.php:4417 in WordPress
 * 7.1.5, under `GraphicEditors`' list, as the save is), the most pixels the request's memory leaves room for: the limit `wp_raise_memory_limit( 'image' )` gives image
 * work (wp-includes/functions.php:7970, its `image_memory_limit` filter at :8023) less the memory the request has taken now, through
 * `GdMemory` (D-2238). Null under Imagick, whose memory is ImageMagick's, and where PHP's memory has no limit.
 *
 * @since 1.9.0
 */
final class WpGdRoom {

	/**
	 * The most pixels, or null where the memory does not hold them.
	 *
	 * @since 1.9.0
	 */
	public static function pixels(): ?int {
		// Chosen under the list the save uses, so a shop's own editor first, which the save leaves out, is not taken for
		// the one that saves (COH-4, PERF-2, D-2291).
		if ( WP_Image_Editor_GD::class !== GraphicEditors::under( static fn(): string|false => _wp_image_editor_choose( array( 'mime_type' => 'image/png' ) ) ) ) {
			return null;
		}
		// The memory PHP has taken from the system, which its limit is held against, not the part of it in use.
		return GdMemory::pixels( self::limit(), memory_get_usage( true ) );
	}

	/**
	 * The memory limit image work runs under, as `wp_raise_memory_limit( 'image' )` sets it, without setting it: the
	 * higher of PHP's and WordPress's for images, -1 where either has none, or PHP's own where it can't be changed.
	 */
	private static function limit(): int {
		$current = wp_convert_hr_to_bytes( (string) ini_get( 'memory_limit' ) );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own filter, read as wp_raise_memory_limit() reads it.
		$image = wp_convert_hr_to_bytes( (string) apply_filters( 'image_memory_limit', defined( 'WP_MAX_MEMORY_LIMIT' ) ? constant( 'WP_MAX_MEMORY_LIMIT' ) : '256M' ) );
		// WordPress raises nothing where PHP's limit is pinned (wp-includes/functions.php:7972-7974; PERF-1, D-2290).
		return GdMemory::limit( $current, $image, wp_is_ini_value_changeable( 'memory_limit' ) );
	}
}
