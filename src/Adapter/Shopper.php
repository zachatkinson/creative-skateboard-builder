<?php
/**
 * The shopper's session and customer, where WooCommerce has loaded none.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use WC_Customer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Makes the shopper known where WooCommerce has loaded no customer: it loads one for a page and for the Store API,
 * and for no other REST request (includes/class-woocommerce.php:347). The session and the customer are made as
 * `wc_load_cart()` makes them (includes/class-woocommerce.php:1228 and :1245); the cart is not (D-138). Each caller
 * says whether it needs the shopper; this is the one place they are made (the 1.6.0 audit's S4-11, D-1213).
 *
 * @since 1.7.0
 */
final class Shopper {

	/**
	 * The request's customer: the one WooCommerce loaded, else one made from the session where the caller needs it,
	 * else none.
	 *
	 * @since 1.7.0
	 *
	 * @param bool $needed Whether the caller needs the shopper where WooCommerce has loaded none.
	 */
	public static function ensure( bool $needed ): ?WC_Customer {
		$customer = get_object_vars( WC() )['customer'] ?? null;
		if ( $customer instanceof WC_Customer ) {
			return $customer;
		}
		if ( ! $needed ) {
			return null;
		}
		// The session by its one starter (COH-B5-8, D-2288); the customer is made on it.
		ShopSession::started();
		WC()->customer = new WC_Customer( get_current_user_id(), true );
		return WC()->customer;
	}
}
