<?php
/**
 * The token a visitor's session owns their graphics by.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The session's own token, read by the one rule `GraphicOwners` reads it by, and let go once its graphics are the
 * account's (#296, D-2741). A port of its own: `GraphicOwners` is 1.9.0's, which gains no method this release calls
 * (D-1351, D-1352).
 *
 * @since 1.10.0
 */
interface GraphicSessions {

	/**
	 * The session's token, or null where there is no session or no token in it. Starts none.
	 *
	 * @since 1.10.0
	 */
	public function token(): ?string;

	/**
	 * Let the session's token go.
	 *
	 * @since 1.10.0
	 */
	public function forget(): void;
}
