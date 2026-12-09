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
use CreativeBranding\SkateboardBuilder\Support\ShopCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the deck's lines of the shopper's cart, each with the graphic it carries (GraphicCartHooks::itemData()):
 * through ShopCart where the request has a cart, else from the shopper's session, where WooCommerce keeps the cart
 * between requests. WooCommerce loads no cart on a REST request (class-woocommerce.php:1033, :734 in 11.3.1), where
 * the editor's Remove graphic is sent. Where neither can be read, the cart is taken to hold it, so a graphic is never
 * deleted from under a line (the lane audit's blocker, D-2740).
 *
 * @since 1.10.0
 */
final class WooGraphicsCarted implements GraphicsCarted {

	/**
	 * WooCommerce's key for the cart in the session (WC_Cart_Session::set_session()).
	 */
	private const string SESSION_CART = 'cart';

	/**
	 * Whether a line of the shopper's cart carries the graphic; true where no cart can be read.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public function carts( string $token ): bool {
		$items = self::items();
		if ( null === $items ) {
			return true;
		}
		foreach ( $items as $item ) {
			$line = Cast::map( Cast::map( $item )[ GraphicLineKeys::CART ] ?? null );
			if ( ( $line['token'] ?? null ) === $token ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * The cart's lines: the request's cart where it has one, else the session's; null where neither is there.
	 *
	 * @return array<mixed>|null
	 */
	private static function items(): ?array {
		if ( null !== ShopCart::held() ) {
			return ShopCart::items();
		}
		$session = ShopSession::started();
		return null === $session ? null : Cast::map( $session->get( self::SESSION_CART ) );
	}
}
