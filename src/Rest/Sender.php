<?php
/**
 * Where a request came from, as the rate limits read it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use CreativeBranding\SkateboardBuilder\Service\CountedAddress;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The connection's own address and what the shop's trusted proxy header holds, read in one place for the routes and
 * the editor's plain form alike (D-2220, audit #16): a route's request carries its headers, which the route passes in;
 * a form's are the server's. Each is read as text and never kept, only counted.
 *
 * @since 1.9.0
 */
final class Sender {

	/**
	 * The connection's address and the trusted header's value, '' for each that is not there.
	 *
	 * @since 1.9.0
	 *
	 * @param string       $header The trusted proxy header's name, or '' where the shop names none.
	 * @param string|false $sent   A route's value of that header ('' where it has none), or false to read the server's.
	 * @return array{string, string}
	 */
	public static function of( string $header, string|false $sent = false ): array {
		// The connection's own address, which counts requests and is never kept (Service\RateLimit). The answers it is
		// read for say no-store, so no cache stands between the address and the count.
		// phpcs:ignore WordPressVIPMinimum.Variables.ServerVariables.UserControlledHeaders, WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___SERVER__REMOTE_ADDR__ -- read as an address or not at all, and only to count.
		$remote = filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ), FILTER_VALIDATE_IP );
		return array( false === $remote ? '' : $remote, '' === $header ? '' : sanitize_text_field( false === $sent ? self::server( $header ) : $sent ) );
	}

	/**
	 * What the request's sender is counted as (`CountedAddress`).
	 *
	 * @since 1.9.0
	 *
	 * @param string       $header The trusted proxy header's name, or ''.
	 * @param string|false $sent   A route's value of that header, or false to read the server's.
	 */
	public static function who( string $header, string|false $sent = false ): string {
		return CountedAddress::of( ...self::of( $header, $sent ) );
	}

	/**
	 * A header's value as the server received it, or ''.
	 *
	 * @param string $header The header's name.
	 */
	private static function server( string $header ): string {
		$key = 'HTTP_' . strtoupper( str_replace( '-', '_', $header ) );
		// phpcs:ignore WordPressVIPMinimum.Variables.ServerVariables.UserControlledHeaders, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the header the shop names for its proxy, read only to count; of() sanitizes it.
		return isset( $_SERVER[ $key ] ) && is_string( $_SERVER[ $key ] ) ? Cast::str( wp_unslash( $_SERVER[ $key ] ) ) : '';
	}
}
