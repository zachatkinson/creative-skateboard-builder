<?php
/**
 * The rate limit's refusal, for the plugin's routes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use WP_REST_Request;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One request counted against the builder's rate limit, by the connection's address or the trusted proxy's header, and
 * the 429 that says how long to wait past it: the state route's and, from 1.9.0, the graphics route's (spec: Your own
 * graphic, Rate).
 *
 * @since 1.9.0
 */
final class LimitAnswer {

	/**
	 * The refusal of a request past the limit, or null where it is within it. Counts the request.
	 *
	 * @since 1.9.0
	 *
	 * @param RateLimit                             $limit   The rate limit.
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	public static function past( RateLimit $limit, WP_REST_Request $request ): ?WP_REST_Response {
		$header = $limit->header();
		// The connection's own address, which counts requests and is never kept (Service\RateLimit). The routes' answers
		// say no-store, so no cache stands between the address and the count.
		// phpcs:ignore WordPressVIPMinimum.Variables.ServerVariables.UserControlledHeaders, WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___SERVER__REMOTE_ADDR__ -- read as an address or not at all, and only to count.
		$remote = filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ), FILTER_VALIDATE_IP );
		$wait   = $limit->wait(
			false === $remote ? '' : $remote,
			'' === $header ? '' : sanitize_text_field( Cast::str( $request->get_header( $header ) ) )
		);
		if ( $wait <= 0 ) {
			return null;
		}
		$refusal = new WP_REST_Response(
			array(
				'code'    => 'cbuild_rate_limited',
				'message' => BuildArguments::tooMany( $wait ),
				'data'    => array( 'status' => 429 ),
			),
			429
		);
		$refusal->header( 'Retry-After', (string) $wait );
		return $refusal;
	}
}
