<?php
/**
 * Whether the cart holds a deck bought alone with a graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Support\ShopCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #415 (D-4077): a complete added with a graphic takes over the lines of decks bought alone with it (D-3810,
 * `DeckAloneTakeOver`), and the builder says so as the add is done, where the cart holds one. A class of its own, as
 * the classes that shipped before it gain no member (D-1351).
 *
 * @since 1.14.0
 */
final class AloneHeld {

	/**
	 * Whether the cart holds a deck bought alone with the graphic.
	 *
	 * @since 1.14.0
	 *
	 * @param string $token The graphic's token.
	 */
	public static function of( string $token ): bool {
		foreach ( ShopCart::items() as $line ) {
			if ( AloneLine::graphic( $line )?->token === $token ) {
				return true;
			}
		}
		return false;
	}
}
