<?php
/**
 * What a customer's stored shop session holds.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A customer's shop session as it is stored, read from another request than theirs: the eraser asks whether a
 * deleted build's copy for Undo is still in it (SEC-11, D-1769). `ShopperSession` is the current request's.
 *
 * @since 1.7.0
 */
interface StoredSessions {

	/**
	 * Whether a customer's stored session holds a value under a key.
	 *
	 * @since 1.7.0
	 *
	 * @param int    $user The customer's user ID.
	 * @param string $key  The session's key.
	 */
	public function holds( int $user, string $key ): bool;
}
