<?php
/**
 * A visitor's graphics' token in WooCommerce's session.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\GraphicSessions;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Through ShopSession, the one way to WooCommerce's session, by SessionGraphicToken's rule (D-2741).
 *
 * @since 1.10.0
 */
final class WooGraphicSessions implements GraphicSessions {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function token(): ?string {
		$session = ShopSession::started();
		return null === $session ? null : SessionGraphicToken::of( $session );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function forget(): void {
		ShopSession::started()?->set( GraphicKeys::SESSION, null );
	}
}
