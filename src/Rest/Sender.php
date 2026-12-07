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
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The connection's own address and what the shop's trusted proxy header holds, read in one place for the routes and
 * the editor's plain form alike (D-2220): a route's request carries its headers, a form's are the server's. Each is
 * read as text and never kept, only counted.
 *
 * @since 1.9.0
 */
final class Sender {

	/**
	 * The connection's address and the trusted header's value, '' for each that is not there.
	 *
	 * @since 1.9.0
	 *
	 * @param string                                     $header  The trusted proxy header's name, or '' where the shop names none.
	 * @param WP_REST_Request<array<string, mixed>>|null $request A route's request, whose headers are read; null for a form's.
	 * @return array{string, string}
	 */
	public static function of( string $header, ?WP_REST_Request $request = null ): array {
		// The connection's own address, which counts requests and is never kept (Service\RateLimit). The answers it is
		// read for say no-store, so no cache stands between the address and the count.
		// phpcs:ignore WordPressVIPMinimum.Variables.ServerVariables.UserControlledHeaders, WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___SERVER__REMOTE_ADDR__ -- read as an address or not at all, and only to count.
		$remote = filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ), FILTER_VALIDATE_IP );
		return array( false === $remote ? '' : $remote, '' === $header ? '' : self::header( $header, $request ) );
	}

	/**
	 * What the request's sender is counted as (`CountedAddress`).
	 *
	 * @since 1.9.0
	 *
	 * @param string                                     $header  The trusted proxy header's name, or ''.
	 * @param WP_REST_Request<array<string, mixed>>|null $request A route's request, or null for a form's.
	 */
	public static function who( string $header, ?WP_REST_Request $request = null ): string {
		return CountedAddress::of( ...self::of( $header, $request ) );
	}

	/**
	 * A header's value as text, from the route's request or the server's.
	 *
	 * @param string                                     $header  The header's name.
	 * @param WP_REST_Request<array<string, mixed>>|null $request A route's request, or null.
	 */
	private static function header( string $header, ?WP_REST_Request $request ): string {
		if ( null !== $request ) {
			return sanitize_text_field( Cast::str( $request->get_header( $header ) ) );
		}
		$key = 'HTTP_' . strtoupper( str_replace( '-', '_', $header ) );
		// phpcs:ignore WordPressVIPMinimum.Variables.ServerVariables.UserControlledHeaders -- the header the shop names for its proxy, read only to count.
		return isset( $_SERVER[ $key ] ) && is_string( $_SERVER[ $key ] ) ? sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) : '';
	}
}
