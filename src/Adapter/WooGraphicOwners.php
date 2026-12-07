<?php
/**
 * Who is asking about a shopper's graphic, through WordPress and WooCommerce's session.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\GraphicOwners;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use WC_Session;
use WC_Session_Handler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A signed-in shopper by their user ID; a guest by a private token of 128 random bits kept in their WooCommerce session,
 * made at their first upload (spec: Your own graphic, Who sees it). WooCommerce starts no session for a REST request
 * (`WooCommerce::init()` leaves it to the Store API), so one is started here: read from the shopper's cookie, and for
 * a first upload given its cookie too.
 *
 * @since 1.9.0
 */
final class WooGraphicOwners implements GraphicOwners {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param bool $start Whether to start a session and its token where there are none.
	 */
	public function current( bool $start ): ?GraphicOwner {
		$user = get_current_user_id();
		if ( $user > 0 ) {
			return GraphicOwner::signedIn( $user );
		}
		$session = self::session();
		if ( null === $session ) {
			return null;
		}
		$token = $session->get( GraphicKeys::SESSION );
		if ( is_string( $token ) && GraphicToken::is( $token ) ) {
			return GraphicOwner::session( $token );
		}
		if ( ! $start ) {
			return null;
		}
		$token = GraphicToken::of( random_bytes( 16 ) );
		$session->set( GraphicKeys::SESSION, $token );
		if ( $session instanceof WC_Session_Handler ) {
			$session->set_customer_session_cookie( true );
			$session->save_data();
		}
		return GraphicOwner::session( $token );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 */
	public function isStaff(): bool {
		return current_user_can( 'manage_woocommerce' );
	}

	/**
	 * The shopper's session, started where the request has none, or null where WooCommerce is not there.
	 */
	private static function session(): ?WC_Session {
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
