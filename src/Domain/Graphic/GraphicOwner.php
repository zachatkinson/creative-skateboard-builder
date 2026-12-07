<?php
/**
 * Who owns a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function hash;
use function preg_match;

/**
 * A signed-in shopper, by their user ID, or a guest, by a private token kept in their shop session (spec: Your own
 * graphic, Who sees it). A session's token is kept only as its SHA-256 hash, so the stored owner can't be sent back as
 * a session's own.
 *
 * @since 1.9.0
 */
final readonly class GraphicOwner {

	/**
	 * Constructor.
	 *
	 * @param string $key `user:<ID>` or `session:<hash>`.
	 */
	private function __construct( public string $key ) {}

	/**
	 * A signed-in shopper.
	 *
	 * @since 1.9.0
	 *
	 * @param int $id Their user ID.
	 */
	public static function signedIn( int $id ): self {
		return new self( 'user:' . $id );
	}

	/**
	 * A guest, by their session's private token.
	 *
	 * @since 1.9.0
	 *
	 * @param string $token The token, as the session keeps it.
	 */
	public static function session( string $token ): self {
		return new self( 'session:' . hash( 'sha256', $token ) );
	}

	/**
	 * An owner as a graphic keeps it.
	 *
	 * @since 1.9.0
	 *
	 * @param string $key The kept key.
	 */
	public static function kept( string $key ): self {
		return new self( $key );
	}

	/**
	 * The user's ID, or 0 for a guest.
	 *
	 * @since 1.9.0
	 */
	public function userId(): int {
		return 1 === preg_match( '/\Auser:(?<id>[1-9]\d*)\z/', $this->key, $found ) ? (int) $found['id'] : 0;
	}
}
