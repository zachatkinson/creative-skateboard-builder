<?php
/**
 * The plugin's REST answers, kept out of caches and search.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use CreativeBranding\SkateboardBuilder\Hookable;
use WP_HTTP_Response;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One filter, hooked once, for every route of the plugin's (the DRY/SOLID audit's COH-B4-5, D-2287): the state route's
 * answers say `no-store`, as stock and prices move, and the graphics routes' `private, no-store`, as each is one
 * shopper's; each says `noindex`. A refusal is kept out the same way.
 *
 * @since 1.9.0
 */
final class PrivateAnswers implements Hookable {

	/**
	 * Add the filter.
	 *
	 * @since 1.9.0
	 */
	public function register(): void {
		add_filter( 'rest_post_dispatch', array( self::class, 'headers' ), 10, 3 );
	}

	/**
	 * Keep an answer of the plugin's routes out of caches and out of search.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $response The response.
	 * @param mixed $server   The server.
	 * @param mixed $request  The request.
	 * @return mixed
	 */
	public static function headers( mixed $response, mixed $server, mixed $request ): mixed {
		unset( $server );
		if ( ! $response instanceof WP_HTTP_Response || ! $request instanceof WP_REST_Request ) {
			return $response;
		}
		$cache = match ( true ) {
			1 === preg_match( '#^/' . RestNamespace::NAME . '/kits/[^/]+/state$#', $request->get_route() ) => ChartAnswer::ours( $response, $request ) ? ChartAnswer::CACHE : 'no-store',
			GraphicAnswers::ours( $request ) => 'private, no-store',
			default                          => null,
		};
		if ( null !== $cache ) {
			$response->header( 'Cache-Control', $cache );
			$response->header( 'X-Robots-Tag', 'noindex' );
		}
		return $response;
	}
}
