<?php
/**
 * The token a WooCommerce session holds for a visitor's graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use WC_Session;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one rule a session's token is read by: `cbuild_graphic_owner`, where it is a token (D-2108). WooGraphicOwners
 * and WooGraphicSessions both read it here (the lane audit's should-fix 2, D-2741).
 *
 * @since 1.10.0
 */
final class SessionGraphicToken {

	/**
	 * The session's token, or null where it holds none.
	 *
	 * @since 1.10.0
	 *
	 * @param WC_Session $session The session.
	 */
	public static function of( WC_Session $session ): ?string {
		$token = $session->get( GraphicKeys::SESSION );
		return is_string( $token ) && GraphicToken::is( $token ) ? $token : null;
	}
}
