<?php
/**
 * A customer's shop session, as WooCommerce stores it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\StoredSessions;
use WC_Session_Handler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a signed-in customer's session through WooCommerce's own handler, `WC_Session_Handler::get_session()`, which
 * a session's key, the user ID, finds in its cache or its table (WooCommerce 11.3.1,
 * `includes/class-wc-session-handler.php:694-723`). Each value is stored serialized; Undo's drop leaves its key null.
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
		$data = ( new WC_Session_Handler() )->get_session( (string) $user, array() );
		return is_array( $data ) && null !== ( $data[ $key ] ?? null ) && '' !== $data[ $key ];
	}
}
