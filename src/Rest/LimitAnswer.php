<?php
/**
 * The rate limit's refusal, and every refusal's answer, for the plugin's routes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use CreativeBranding\SkateboardBuilder\Front\GraphicForm;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use WP_REST_Request;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One request counted against the builder's rate limit, by the connection's address or the trusted proxy's header, and
 * the 429 that says how long to wait past it: the state route's and, from 1.9.0, the graphics route's (spec: Your own
 * graphic, Rate). `refusal()` builds every refusal's answer, the 507 and 503 of an upload among them, not only a
 * rate limit's (D-2287); it keeps the name it shipped with, as the API's snapshot reads the codes passed to it (W6-7,
 * D-3922).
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
		return self::after( $limit->wait( ...RequestSender::of( $limit, $request ) ) );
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
		return $wait > 0 ? self::refusal( GraphicForm::LIMITED, BuildArguments::tooMany( $wait ), 429, $wait ) : null;
	}

	/**
	 * A refusal's answer, as the routes give each: its code, its words and its status, and `Retry-After` where waiting
	 * helps (COH-B4-6, D-2287).
	 *
	 * @since 1.9.0
	 *
	 * @param string $code    The code.
	 * @param string $message The words.
	 * @param int    $status  The status, HTTP's.
	 * @param int    $wait    The seconds to wait, or 0.
	 * @phpstan-param int<100, 599> $status
	 */
	public static function refusal( string $code, string $message, int $status, int $wait ): WP_REST_Response {
		$answer = new WP_REST_Response(
			array(
				'code'    => $code,
				'message' => $message,
				'data'    => array( 'status' => $status ),
			),
			$status
		);
		if ( $wait > 0 ) {
			$answer->header( 'Retry-After', (string) $wait );
		}
		return $answer;
	}
}
