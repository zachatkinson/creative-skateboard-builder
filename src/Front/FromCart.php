<?php
/**
 * The link's key for a build opened from the cart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The link key the cart's Edit build sets to `1`, so the build's graphic goes back on the deck (#384, D-3842). A front
 * query key, beside the link that reads it, as `AloneMode::KEY` is, not in the `CartArts` port (the 1.13.0 whole
 * read's F6-4).
 *
 * @since 1.13.0
 */
final class FromCart {

	/**
	 * The key, `1` where the build was opened from the cart.
	 *
	 * @since 1.13.0
	 */
	public const string KEY = '_cart';
}
