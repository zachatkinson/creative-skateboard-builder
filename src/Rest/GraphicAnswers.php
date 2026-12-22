<?php
/**
 * What the graphics' routes answer alike.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use WP_Error;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The graphics' routes' shared answers (D-2104): the nonce's refusal, the 404 for a graphic that is not the asker's,
 * whether a request is to one of their routes, the token's and the kit's arguments, and a refused upload's status. The upload's route and
 * the editor's placement route both answer through it; `PrivateAnswers` keeps every answer out of caches and search.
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
	 * The upload's path, under the plugin's namespace (COH-12, D-2287).
	 *
	 * @since 1.9.0
	 */
	public const string UPLOADS = '/graphics';

	/**
	 * A graphic's placement's path, after its token's, and a kit's placement's, after `UPLOADS`.
	 *
	 * @since 1.9.0
	 */
	public const string PLACEMENT = '/placement';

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
		// With the next step, as the editor shows the message as sent (the 1.11.0 release audit's U-4, D-3553).
		return new WP_Error( 'cbuild_no_graphic', __( 'This graphic can\'t be found. Upload it again.', 'creative-skateboard-builder' ), array( 'status' => 404 ) );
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
		return 1 === preg_match( '#^/' . RestNamespace::NAME . self::UPLOADS . '(?:/' . GraphicToken::ROUTE . '(?:' . self::PLACEMENT . ')?|' . self::PLACEMENT . ')?$#D', $request->get_route() );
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

	/**
	 * The answer's status for a refused upload: HTTP's, so the edge's, not the words' (COH-8, D-2287).
	 *
	 * @since 1.9.0
	 *
	 * @param UploadRefusal $reason Why.
	 * @return int<400, 499>|int<500, 599>
	 */
	public static function status( UploadRefusal $reason ): int {
		return match ( $reason ) {
			UploadRefusal::Bytes, UploadRefusal::Pixels, UploadRefusal::Memory, UploadRefusal::Saved => 413,
			UploadRefusal::Type                                 => 415,
			UploadRefusal::Unreadable                           => 422,
			UploadRefusal::Full                                 => 409,
			UploadRefusal::Off                                  => 404,
			UploadRefusal::Hourly                               => 429,
			UploadRefusal::SiteFull, UploadRefusal::Unavailable, UploadRefusal::MemoryShort => 503,
			default                                             => 400,
		};
	}

	/**
	 * The kit's argument, the upload's and the placements' (COH-B4-8, D-2287).
	 *
	 * @since 1.9.0
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function kit(): array {
		return array(
			'kit' => array(
				'type'     => 'integer',
				'minimum'  => 1,
				'required' => true,
			),
		);
	}
}
