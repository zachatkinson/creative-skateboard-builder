<?php
/**
 * A visitor's graphics carried into their account as they sign in.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Hooks;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\GraphicHandover;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * As WooCommerce moves a guest's session to the account they sign in to, on the review's Sign in to save this build,
 * at checkout or anywhere else, the graphics the session's token owns become the account's, so the build keeps its
 * graphic and where it was placed, which the session carries (#296, D-2739, amending D-2108). GraphicHooks hears the
 * action and builds this only then, so the boot builds nothing more (D-2498).
 *
 * @since 1.10.0
 */
final class GraphicSignIn {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicHandover $handover Gives the graphics to the account.
	 */
	public function __construct( private GraphicHandover $handover ) {}

	/**
	 * The session's graphics given to the account, and its token let go: nothing is left for it to own.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $guest The guest's former session ID.
	 * @param mixed $user  The account's user ID, as a string.
	 */
	public function carried( mixed $guest, mixed $user = '' ): void {
		unset( $guest );
		$user    = Cast::int( $user );
		$session = function_exists( 'WC' ) ? WC()->session : null;
		if ( $user < 1 || null === $session ) {
			return;
		}
		$token = $session->get( GraphicKeys::SESSION );
		if ( ! is_string( $token ) || ! GraphicToken::is( $token ) ) {
			return;
		}
		$this->handover->give( GraphicOwner::session( $token )->key, GraphicOwner::signedIn( $user )->key );
		$session->set( GraphicKeys::SESSION, null );
	}
}
