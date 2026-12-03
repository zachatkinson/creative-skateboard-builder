<?php
/**
 * The build this request's address carries.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The build this request's address carries under `cbuild`: read as a build link, or passed on unread. Not on
 * `BuildLink`, which a request that began on 1.6.0 can hold without them (D-1351).
 *
 * @since 1.7.0
 */
final class RequestedBuild {

	/**
	 * The build in the address of this request. A GET's query is read and nothing is changed by it, so no nonce is
	 * asked for: a build link is shared, and each ID in it is checked by the state before anything is shown.
	 *
	 * @since 1.7.0 From 0.6.0, `BuilderPage::requested()`.
	 */
	public static function link(): BuildLink {
		return BuildLink::read( self::sent() );
	}

	/**
	 * What this request sent under `cbuild`, as text, unread: for a page that passes a build on to the builder's own,
	 * which reads it there.
	 *
	 * @since 1.7.0 From 0.6.0, `BuilderPage::sent()`.
	 */
	public static function sent(): mixed {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- as link() says.
		return isset( $_GET[ BuildLink::PARAM ] ) ? map_deep( wp_unslash( $_GET[ BuildLink::PARAM ] ), 'sanitize_text_field' ) : null;
	}
}
