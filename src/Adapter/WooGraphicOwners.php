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
use CreativeBranding\SkateboardBuilder\Support\StaffCapability;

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
		$session = ShopSession::started();
		if ( null === $session ) {
			return null;
		}
		// One rule for the session's token, which the sign-in reads too (D-2741).
		$token = SessionGraphicToken::of( $session );
		if ( null !== $token ) {
			return GraphicOwner::session( $token );
		}
		if ( ! $start ) {
			return null;
		}
		$token = GraphicToken::of( random_bytes( 16 ) );
		$session->set( GraphicKeys::SESSION, $token );
		// The cookie and the save, where the session has them, whatever its class (ALL-E2, D-2976).
		SessionKept::persist( $session );
		return GraphicOwner::session( $token );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 */
	public function isStaff(): bool {
		return StaffCapability::held();
	}
}
