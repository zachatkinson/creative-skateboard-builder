<?php
/**
 * A shop's own session handler, put in WooCommerce's place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use WC_Session;

/**
 * A session handler that extends `WC_Session` alone and keeps its customers' sessions somewhere of its own, as a site
 * may set one through `woocommerce_session_handler` (the 1.14.0 rotation read's ROT-S-1). It answers
 * `get_session()` as `WC_Session_Handler` does, from what a test put in `$stored`.
 */
final class OwnSessionHandler extends WC_Session {

	/**
	 * Each customer's stored session, by session key, each value serialized as WooCommerce stores it.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	public static array $stored = array();

	/**
	 * A customer's stored session, as `WC_Session_Handler::get_session()` gives it.
	 *
	 * @param string $customer_id   The session's key.
	 * @param mixed  $default_value What to give when there is none.
	 * @return mixed
	 */
	public function get_session( $customer_id, $default_value = false ) {
		return self::$stored[ $customer_id ] ?? $default_value;
	}
}
