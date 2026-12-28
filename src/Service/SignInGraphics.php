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
use CreativeBranding\SkateboardBuilder\Port\GraphicsLeft;
use CreativeBranding\SkateboardBuilder\Port\Logger;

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
	 * Counts what a handover left with the token, from 1.14.0, given by the container through `withLeft()`. Without
	 * it the token is let go whatever was left.
	 *
	 * @var GraphicsLeft|null
	 */
	private ?GraphicsLeft $left = null;

	/**
	 * Where graphics left with the token are written, from 1.14.0, at most hourly.
	 *
	 * @var Logger|null
	 */
	private ?Logger $logger = null;

	/**
	 * These graphics, keeping the token while the site would not move one, and saying so in the log (ROT-S-7).
	 *
	 * @since 1.14.0
	 *
	 * @param GraphicsLeft $left   Counts the graphics a handover could not move.
	 * @param Logger       $logger Where they are written, at most hourly.
	 */
	public function withLeft( GraphicsLeft $left, Logger $logger ): self {
		$given         = clone $this;
		$given->left   = $left;
		$given->logger = $logger;
		return $given;
	}

	/**
	 * A sign-in was taken. One the shop's own pages didn't send lets go of the session's token before WooCommerce
	 * moves the session, so the graphics stay with the token, for the retention, and none follows the browser into an
	 * account another site's form chose: wp-login.php takes a sign-in with no nonce (the release audit's SEC-2,
	 * D-2831).
	 *
	 * @since 1.10.0
	 *
	 * @param bool $fromShop Whether the shop's own pages sent it.
	 */
	public function signedIn( bool $fromShop ): void {
		if ( ! $fromShop ) {
			$this->sessions->forget();
		}
	}

	/**
	 * Carry the session's graphics into the account. How many came. From 1.14.0, where the site would not move one,
	 * the token is kept, so the next sign-in carries what is left, and the log says so: a token let go would leave the
	 * graphic with no one who could place it (ROT-S-7).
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
		$from  = GraphicOwner::session( $token )->key;
		$given = $this->handover->give( $from, GraphicOwner::signedIn( $user )->key );
		if ( null !== $this->left && $this->left->left( $from ) > 0 ) {
			$this->logger?->hourly( 'graphic_not_given', Logger::WARNING, 'A shopper\'s graphic could not be moved to the account they signed in to, so their session keeps it, to be moved at their next sign-in. The site refused to save the graphic\'s owner.' );
			return $given;
		}
		$this->sessions->forget();
		return $given;
	}
}
