<?php
/**
 * Where a route's request came from.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use CreativeBranding\SkateboardBuilder\Service\CountedAddress;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A route's request read as `Sender` reads it, with the trusted proxy header the shop's rate limit names, taken from
 * the request's own headers (D-2220). One place for the routes that count a request: the state route's limit, the
 * graphics' upload, read and delete, and the placement (the 1.13.0 whole read's W6-1, D-3920).
 *
 * @since 1.13.0
 */
final class RequestSender {

	/**
	 * The connection's address and the trusted header's value, as `Sender::of()` gives them.
	 *
	 * @since 1.13.0
	 *
	 * @param RateLimit                             $limit   The rate limit, which names the header.
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return array{string, string}
	 */
	public static function of( RateLimit $limit, WP_REST_Request $request ): array {
		$header = $limit->header();
		return Sender::of( $header, Cast::str( $request->get_header( $header ) ) );
	}

	/**
	 * What the request's sender is counted as (`CountedAddress`), as `Sender::who()` gives it.
	 *
	 * @since 1.13.0
	 *
	 * @param RateLimit                             $limit   The rate limit, which names the header.
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	public static function who( RateLimit $limit, WP_REST_Request $request ): string {
		return CountedAddress::of( ...self::of( $limit, $request ) );
	}
}
