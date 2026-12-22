<?php
/**
 * Whether the request draws the product edit screen.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The product edit screen, where the Build tab and the Part specs panel load their styles and scripts: the check both
 * hooks wrote (the 1.13.0 release audit's ADM-24, D-3899). A class of its own, as both hooks are 1.12.0's (D-1351).
 *
 * @since 1.13.0
 */
final class ProductScreen {

	/**
	 * Whether the current screen is the product edit screen.
	 *
	 * @since 1.13.0
	 */
	public static function is(): bool {
		$screen = get_current_screen();
		return null !== $screen && 'product' === $screen->id;
	}
}
