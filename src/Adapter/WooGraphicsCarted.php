<?php
/**
 * Whether WooCommerce's cart holds a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\GraphicsCarted;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the deck's lines of the session's cart, each with the graphic it carries (GraphicCartHooks::itemData()).
 *
 * @since 1.10.0
 */
final class WooGraphicsCarted implements GraphicsCarted {

	/**
	 * Whether a line of the shopper's cart carries the graphic; none where there is no cart.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function carts( string $token ): bool {
		$cart = function_exists( 'WC' ) ? WC()->cart : null;
		if ( null === $cart ) {
			return false;
		}
		foreach ( $cart->get_cart() as $item ) {
			$line = Cast::map( Cast::map( $item )[ GraphicLineKeys::CART ] ?? null );
			if ( ( $line['token'] ?? null ) === $token ) {
				return true;
			}
		}
		return false;
	}
}
