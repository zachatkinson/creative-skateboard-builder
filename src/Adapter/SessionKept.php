<?php
/**
 * A session written so it outlasts the request.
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
 * Sets the session's cookie and saves its data, so what a visitor's request put in it is there on the next: WooCommerce
 * sets no cookie for a REST request of its own accord (D-2108). `WooGraphicOwners` and `WooPlacedArts` each wrote the
 * two calls, behind `instanceof WC_Session_Handler` (D-2773). A site may put a handler of its own in WooCommerce's
 * place through `woocommerce_session_handler` (class-woocommerce.php:1272, WooCommerce 11.3.1) that extends
 * `WC_Session` alone, and core calls both methods on whatever is there (class-wc-form-handler.php:964,
 * class-wc-checkout.php:1270). So each is called where the session has it, whatever its class (the 1.10.0 audit's
 * ALL-E2, D-2976).
 *
 * @since 1.10.0
 */
final class SessionKept {

	/**
	 * Set the session's cookie and save its data, each where the session can.
	 *
	 * @since 1.10.0
	 *
	 * @param WC_Session $session The session.
	 */
	public static function persist( WC_Session $session ): void {
		if ( method_exists( $session, 'set_customer_session_cookie' ) ) {
			$session->set_customer_session_cookie( true );
		}
		if ( method_exists( $session, 'save_data' ) ) {
			$session->save_data();
		}
	}
}
