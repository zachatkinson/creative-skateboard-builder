<?php
/**
 * A customer's shop session, as WooCommerce stores it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\StoredSessions;
use WC_Session;
use WC_Session_Handler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a signed-in customer's session through the shop's session handler: the class `woocommerce_session_handler`
 * names, as WooCommerce builds it (class-woocommerce.php:1319 and wc-core-functions.php:2480, WooCommerce 11.4.0).
 * A site may put its own handler there, which extends `WC_Session` alone (D-2976), and keeps its sessions where it
 * likes; each such handler that reads a stored session answers `get_session()` as `WC_Session_Handler` does
 * (includes/class-wc-session-handler.php:694-723), by the session's key, the user ID. A handler with no
 * `get_session()` is read as WooCommerce's own, from its table, as before (the 1.14.0 rotation read's ROT-S-1).
 * Each value is stored serialized; Undo's drop leaves its key null.
 *
 * @since 1.7.0
 */
final class WooStoredSessions implements StoredSessions {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.7.0
	 *
	 * @param int    $user The customer's user ID.
	 * @param string $key  The session's key.
	 */
	public function holds( int $user, string $key ): bool {
		if ( $user < 1 || ! class_exists( WC_Session_Handler::class ) ) {
			return false;
		}
		$data = self::stored( (string) $user );
		return is_array( $data ) && null !== ( $data[ $key ] ?? null ) && '' !== $data[ $key ];
	}

	/**
	 * A customer's stored session, read by the shop's session handler where it can read one, else by WooCommerce's own.
	 *
	 * @param string $customer The session's key, the user ID.
	 */
	private static function stored( string $customer ): mixed {
		$class   = apply_filters( 'woocommerce_session_handler', WC_Session_Handler::class ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		$handler = is_string( $class ) && is_a( $class, WC_Session::class, true ) ? new $class() : null;
		if ( null === $handler || ! method_exists( $handler, 'get_session' ) ) {
			$handler = new WC_Session_Handler();
		}
		return $handler->get_session( $customer, array() );
	}
}
