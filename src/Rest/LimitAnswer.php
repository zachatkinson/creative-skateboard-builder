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
		return self::after( $limit->wait( ...Sender::of( $header, Cast::str( $request->get_header( $header ) ) ) ) );
	}

	/**
	 * The refusal of a request that must wait some seconds, or null where it need not (`Service\PlacementRate`,
	 * D-2235).
	 *
	 * @since 1.9.0
	 *
	 * @param int $wait The seconds to wait.
	 */
	public static function after( int $wait ): ?WP_REST_Response {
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
