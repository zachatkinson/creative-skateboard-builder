<?php
/**
 * Whether a form was sent from the shop's own pages.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A visitor's nonce is one value for every visitor while the tick lasts, since WooCommerce binds a signed-out nonce to
 * the session only for its own actions (WooCommerce 11.3.1, includes/class-wc-session-handler.php:653-656), and the
 * session's cookie has no SameSite attribute, so a browser that sends it on another site's form would let that site
 * act for the shopper. A form the plugin takes from a visitor is taken only where the browser says it came from the
 * shop's own pages (audit SEC-1, D-2270): `Sec-Fetch-Site: same-origin` where the browser sends it; else an `Origin`
 * whose scheme, host and port are the site's (the scheme from 1.11.0, D-3411); else, where there is no `Origin` or it
 * is `null`, a `Referer` whose are. A request that says none of these is refused: every browser the plugin supports
 * sends `Origin` with a form's POST.
 *
 * @since 1.9.0
 */
final class SameOrigin {

	/**
	 * Whether this request came from the shop's own pages.
	 *
	 * @since 1.9.0
	 */
	public static function is(): bool {
		$fetch = self::header( 'HTTP_SEC_FETCH_SITE' );
		if ( '' !== $fetch ) {
			return 'same-origin' === $fetch;
		}
		$origin = self::header( 'HTTP_ORIGIN' );
		$from   = '' === $origin || 'null' === $origin ? self::header( 'HTTP_REFERER' ) : $origin;
		$home   = self::host( home_url( '/' ) );
		return null !== $home && self::host( $from ) === $home;
	}

	/**
	 * An address's origin: its scheme and host, lower case, and its port, the scheme's own where it is left out, or
	 * null where it names no host. An http page on the shop's host is another origin, and `:443` written out on https
	 * is the same as none (the 1.11.0 audit's ALL-D-10, D-3411).
	 *
	 * @param string $address The address.
	 * @return array{string, string, int|null}|null
	 */
	private static function host( string $address ): ?array {
		$parts = wp_parse_url( $address );
		if ( ! is_array( $parts ) || ! isset( $parts['host'] ) ) {
			return null;
		}
		$scheme = strtolower( $parts['scheme'] ?? '' );
		$port   = Cast::int( $parts['port'] ?? null );
		return array( $scheme, strtolower( $parts['host'] ), 0 === $port ? self::port( $scheme ) : $port );
	}

	/**
	 * A web scheme's own port, which an address may leave out, or null for another scheme, which has none.
	 *
	 * @param string $scheme The scheme, lower case.
	 */
	private static function port( string $scheme ): ?int {
		return match ( $scheme ) {
			'http'  => 80,
			'https' => 443,
			default => null,
		};
	}

	/**
	 * A header the request sent, or '' where it sent none.
	 *
	 * @param string $name Its name, as PHP keeps it.
	 */
	private static function header( string $name ): string {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- compared with fixed values and the site's own address alone, never stored or shown.
		return isset( $_SERVER[ $name ] ) && is_string( $_SERVER[ $name ] ) ? trim( wp_unslash( $_SERVER[ $name ] ) ) : '';
	}
}
