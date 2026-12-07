<?php
/**
 * What the graphics' routes answer alike.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use WP_Error;
use WP_HTTP_Response;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The graphics' routes' shared answers (D-2104): the nonce's refusal, the 404 for a graphic that is not the asker's,
 * and the headers that keep every answer out of caches and search. The upload's route and the editor's placement
 * route both answer through it.
 *
 * @since 1.9.0
 */
final class GraphicAnswers {

	/**
	 * The nonce's action.
	 *
	 * @since 1.9.0
	 */
	public const string NONCE = 'cbuild_graphic';

	/**
	 * The code a request whose nonce is stale is refused with, by the routes and the plain form (D-2229).
	 *
	 * @since 1.9.0
	 */
	public const string STALE = 'cbuild_graphic_nonce';

	/**
	 * The refusal of a request without the routes' nonce in `X-CBuild-Nonce`, or null.
	 *
	 * @since 1.9.0
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	public static function nonce( WP_REST_Request $request ): ?WP_Error {
		$nonce = sanitize_text_field( Cast::str( $request->get_header( 'X-CBuild-Nonce' ) ) );
		if ( false !== wp_verify_nonce( $nonce, self::NONCE ) ) {
			return null;
		}
		return new WP_Error( self::STALE, GraphicWords::stale(), array( 'status' => 403 ) );
	}

	/**
	 * The answer for a graphic that is not there, or not the asker's.
	 *
	 * @since 1.9.0
	 */
	public static function missing(): WP_Error {
		return new WP_Error( 'cbuild_no_graphic', __( 'This graphic isn\'t here.', 'creative-skateboard-builder' ), array( 'status' => 404 ) );
	}

	/**
	 * Keep an answer of the graphics' routes out of caches and out of search.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $response The response.
	 * @param mixed $request  The request.
	 * @return mixed
	 */
	public static function privately( mixed $response, mixed $request ): mixed {
		if ( $response instanceof WP_HTTP_Response && $request instanceof WP_REST_Request && self::ours( $request ) ) {
			$response->header( 'Cache-Control', 'private, no-store' );
			$response->header( 'X-Robots-Tag', 'noindex' );
		}
		return $response;
	}

	/**
	 * Whether a request is for one of the graphics' routes: an upload, a graphic, its placement, or a kit's placement
	 * taken off.
	 *
	 * @since 1.9.0
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	public static function ours( WP_REST_Request $request ): bool {
		return 1 === preg_match( '#^/' . RestNamespace::NAME . '/graphics(?:/' . GraphicToken::ROUTE . '(?:/placement)?|/placement)?$#D', $request->get_route() );
	}

	/**
	 * The token's argument.
	 *
	 * @since 1.9.0
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function token(): array {
		return array(
			'token' => array(
				'type'     => 'string',
				'pattern'  => '^' . GraphicToken::ROUTE . '$',
				'required' => true,
			),
		);
	}
}
