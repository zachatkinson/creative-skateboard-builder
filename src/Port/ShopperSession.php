<?php
/**
 * The shopper's session.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Keeps a value for the shopper between their requests, as the shop's session does: gone when the session ends. A
 * request with no session keeps nothing (S3-9, D-1128).
 *
 * @since 1.7.0
 */
interface ShopperSession {

	/**
	 * What is kept under the key, or null.
	 *
	 * @since 1.7.0
	 *
	 * @param string $key The key.
	 */
	public function get( string $key ): mixed;

	/**
	 * Keep a value under the key; null forgets it.
	 *
	 * @since 1.7.0
	 *
	 * @param string $key   The key.
	 * @param mixed  $value What to keep.
	 */
	public function set( string $key, mixed $value ): void;
}
