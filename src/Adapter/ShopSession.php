<?php
/**
 * The shopper's WooCommerce session.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use WC_Session;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The shopper's session, started where the request has none (D-2108): WooCommerce starts none for a REST request
 * (`WooCommerce::init()` leaves it to the Store API), and the graphics' routes need it to know whose a graphic is and
 * where it is placed.
 *
 * @since 1.9.0
 */
final class ShopSession {

	/**
	 * The session, or null where WooCommerce is not there.
	 *
	 * @since 1.9.0
	 */
	public static function started(): ?WC_Session {
		if ( ! function_exists( 'WC' ) ) {
			return null;
		}
		$session = get_object_vars( WC() )['session'] ?? null;
		if ( ! $session instanceof WC_Session ) {
			WC()->initialize_session();
			$session = get_object_vars( WC() )['session'] ?? null;
		}
		return $session instanceof WC_Session ? $session : null;
	}
}
