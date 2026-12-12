<?php
/**
 * The shopper's cart as the request or the session holds it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The cart's items: the request's cart where it loaded one, else the session's own copy, where WooCommerce keeps the
 * cart between requests (`cart`: includes/class-wc-cart-session.php:125 and :304, WooCommerce 11.3.1). WooCommerce
 * loads no cart on a REST request but the Store API's (class-woocommerce.php:1033, :734). `WooCart::held()` and
 * `WooGraphicsCarted` each wrote the rule, and differed only in what no session meant to them (D-2740); here it is
 * null, and each says what it takes that for (the 1.10.0 audit's ALL-E3, D-2975).
 *
 * @since 1.10.0
 */
final class SessionCart {

	/**
	 * WooCommerce's key for the cart in the session (WC_Cart_Session::set_session()).
	 */
	private const string KEY = 'cart';

	/**
	 * The items, by cart key, or null where the request has no cart and the shopper no session. The session is started
	 * by its one starter, so its cookie is read and none is set, and the cart is not loaded (D-138, D-2288).
	 *
	 * @since 1.10.0
	 *
	 * @return array<mixed>|null
	 */
	public static function items(): ?array {
		if ( null !== ShopCart::held() ) {
			return ShopCart::items();
		}
		$session = ShopSession::started();
		return null === $session ? null : Cast::map( $session->get( self::KEY ) );
	}
}
