<?php
/**
 * The nonce a graphic's address carries, for reading that graphic alone.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use Closure;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An image element sends no header, and WordPress reads a REST request that carries the sign-in cookie and no
 * `wp_rest` nonce as no one's (`rest_cookie_check_errors()`, wp-includes/rest-api.php:1250 in WordPress 7.2). Until
 * 1.10.0 a graphic's address carried that nonce in `_wpnonce`; an address is kept in server logs, browser histories
 * and referrers, and that nonce signs every REST request the shopper or staff can make (the release audit's SEC-10,
 * D-2876).
 *
 * The address now carries a nonce made for reading its graphic, `nonce`. Where WordPress read the request as no
 * one's and the nonce is the cookie's user's for that graphic, the route's read runs as that user, and the request is
 * no one's again once it is read. The nonce names no one by itself, changes nothing, and reads no other graphic; a
 * wrong one reads as no one, so the answer is the 404 of a graphic that is not there.
 *
 * @since 1.10.0
 */
final class GraphicReadNonce {

	/**
	 * The query parameter the address carries it in.
	 *
	 * @since 1.10.0
	 */
	public const string PARAM = 'nonce';

	/**
	 * The nonce's action for one graphic.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public static function action( string $token ): string {
		return 'cbuild_graphic_read_' . $token;
	}

	/**
	 * The nonce for one graphic, for whoever the page is drawn for.
	 *
	 * @since 1.10.0
	 *
	 * @param string $token The graphic's token.
	 */
	public static function of( string $token ): string {
		return wp_create_nonce( self::action( $token ) );
	}

	/**
	 * Read a graphic as the user the browser's sign-in cookie names, where the request is no one's and carries that
	 * user's nonce for the graphic; as the request stands otherwise. A user WordPress kept, by its own nonce or
	 * another sign-in, is left as they are.
	 *
	 * @since 1.10.0
	 *
	 * @template T
	 *
	 * @param string       $sent  The nonce the address carried, or empty.
	 * @param string       $token The graphic's token.
	 * @param Closure(): T $read  The read.
	 * @return T
	 */
	public static function reading( string $sent, string $token, Closure $read ): mixed {
		if ( '' === $sent || is_user_logged_in() ) {
			return $read();
		}
		// wp-includes/pluggable.php:788 (WordPress 7.2): the user of a sign-in cookie that is whole, unexpired and
		// signed, with a session that still stands; false otherwise.
		$user = wp_validate_auth_cookie( '', 'logged_in' );
		if ( false === $user ) {
			return $read();
		}
		wp_set_current_user( $user );
		try {
			// A nonce is checked for the current user and their cookie's session (pluggable.php:2507).
			if ( false === wp_verify_nonce( $sent, self::action( $token ) ) ) {
				wp_set_current_user( 0 );
			}
			return $read();
		} finally {
			wp_set_current_user( 0 );
		}
	}
}
