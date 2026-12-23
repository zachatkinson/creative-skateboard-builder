<?php
/**
 * The shopper's cart, where the request has one.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WC_Cart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one way the plugin reaches WooCommerce's cart. WooCommerce declares `WC()->cart` a cart, but it is null on a
 * request that loaded none (a REST request but the Store API's, a cron run, an order made by hand), so it is read as
 * it is, and no cart reads as an empty one (the 1.6.0 audit's S4-3, D-1216).
 *
 * @since 1.7.0
 */
final class ShopCart {

	/**
	 * The cart, where this request has one.
	 *
	 * @since 1.7.0
	 */
	public static function held(): ?WC_Cart {
		// No cart where WooCommerce is not loaded, as in the unit tests a builder's review reaches it from (#415).
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}
		$cart = get_object_vars( WC() )['cart'] ?? null;
		return $cart instanceof WC_Cart ? $cart : null;
	}

	/**
	 * The cart's items, by cart key; none where the request has no cart.
	 *
	 * @since 1.7.0
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function items(): array {
		return self::held()?->get_cart() ?? array();
	}

	/**
	 * One item of the cart, by its cart key; none where there is no such line or no cart.
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The line's cart key.
	 * @return array<string, mixed>
	 */
	public static function item( string $key ): array {
		return self::held()?->get_cart_item( $key ) ?? array();
	}
}
