<?php
/**
 * Whether the cart holds a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A deck's line of the shopper's cart carries the graphic placed on it (D-2202), so Remove graphic keeps one a line
 * holds (#300, D-2737).
 *
 * @since 1.10.0
 */
interface GraphicsCarted {

	/**
	 * Whether a line of the shopper's cart carries the graphic.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function carts( string $token ): bool;
}
