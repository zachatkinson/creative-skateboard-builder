<?php
/**
 * Rules printed inline, on a handle of the plugin's own with no file.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A handle with no file, the rules added to it, and the handle enqueued: WordPress prints what is added to it and asks
 * for nothing (D-450). `Admin\InlineStyles::add()` did this for the admin's screens (D-1313), and My builds, the start
 * button and the order screen's boxes each wrote the three calls (the 1.14.0 whole read's FRT-202). The ticket page,
 * whose template prints its styles, and the carts' lines, registered once for both carts, keep their own calls.
 *
 * @since 1.14.0
 */
final class InlineStyle {

	/**
	 * Register the handle with no file, add the rules to it, and enqueue it.
	 *
	 * @since 1.14.0
	 *
	 * @param string       $handle The handle, the plugin's own.
	 * @param string       $rules  The rules, as `Inline::text()` gives a stylesheet.
	 * @param list<string> $needs  The handles it is printed after.
	 */
	public static function add( string $handle, string $rules, array $needs = array() ): void {
		wp_register_style( $handle, false, $needs, CBUILD_VERSION );
		wp_add_inline_style( $handle, $rules );
		wp_enqueue_style( $handle );
	}
}
