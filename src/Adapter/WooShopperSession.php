<?php
/**
 * The shopper's session, as WooCommerce keeps it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\ShopperSession;
use WC_Session;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps a value in WooCommerce's session for the shopper (`WC()->session`), and nothing where a request has none.
 *
 * @since 1.7.0
 */
final class WooShopperSession implements ShopperSession {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The key.
	 */
	public function get( string $key ): mixed {
		return self::session()?->get( $key );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.7.0
	 *
	 * @param string $key   The key.
	 * @param mixed  $value What to keep.
	 */
	public function set( string $key, mixed $value ): void {
		self::session()?->set( $key, $value );
	}

	/**
	 * WooCommerce's session, where the request has one.
	 */
	private static function session(): ?WC_Session {
		$session = function_exists( 'WC' ) ? WC()->session : null;
		return $session instanceof WC_Session ? $session : null;
	}
}
