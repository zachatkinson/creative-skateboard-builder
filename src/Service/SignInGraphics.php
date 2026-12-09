<?php
/**
 * A visitor's graphics carried into the account they sign in to.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Port\GraphicHandover;
use CreativeBranding\SkateboardBuilder\Port\GraphicSessions;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * As WooCommerce moves a guest's session to the account they sign in to, the graphics the session's token owns become
 * the account's, and the token is let go: the build keeps its graphic and where it was placed, which the session carries
 * (#296, D-2739, D-2741). Nothing is deleted, even past the account's count: the next upload makes room (D-2746).
 *
 * @since 1.10.0
 */
final class SignInGraphics {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicSessions $sessions The session's token.
	 * @param GraphicHandover $handover Gives the graphics to the account.
	 */
	public function __construct( private GraphicSessions $sessions, private GraphicHandover $handover ) {}

	/**
	 * Carry the session's graphics into the account. How many came.
	 *
	 * @since 1.10.0
	 *
	 * @param int $user The account's user ID.
	 */
	public function carry( int $user ): int {
		$token = $user > 0 ? $this->sessions->token() : null;
		if ( null === $token ) {
			return 0;
		}
		$given = $this->handover->give( GraphicOwner::session( $token )->key, GraphicOwner::signedIn( $user )->key );
		$this->sessions->forget();
		return $given;
	}
}
