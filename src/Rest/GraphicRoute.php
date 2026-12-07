<?php
/**
 * The route shoppers' graphics are uploaded, read and deleted through.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use WP_Error;
use WP_HTTP_Response;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `cbuild/v1/graphics` (spec: Your own graphic, Uploads (A1)):
 *
 * - **`POST /graphics`** takes one file, `graphic`, as a form upload, with the nonce `cbuild_graphic` in the
 *   `X-CBuild-Nonce` header. It counts against the builder's rate limit, as the state route does, and answers 201 with
 *   the graphic's details, or a refusal in words with its code.
 * - **`GET /graphics/<token>`** serves the file to the shopper who uploaded it and to staff who can manage orders,
 *   with its stored type, `Content-Disposition: inline`, `X-Content-Type-Options: nosniff`, `Cache-Control: private,
 *   no-store` and a policy that runs nothing. It takes no nonce, so an `<img>` can ask for it: who may see it is
 *   checked from the session, not the request (D-2104).
 * - **`DELETE /graphics/<token>`** deletes the shopper's own graphic that no order holds, with the nonce.
 *
 * Anyone else, and a token that names nothing, gets 404, never 403, so a token says nothing to whoever guessed it.
 * Each answer says `no-store` and `noindex`. The route holds no rule of its own: the services decide.
 *
 * @since 1.9.0
 */
final class GraphicRoute implements Hookable {

	/**
	 * The nonce's action.
	 *
	 * @since 1.9.0
	 */
	public const string NONCE = 'cbuild_graphic';

	/**
	 * The form field the file is sent in.
	 *
	 * @since 1.9.0
	 */
	public const string FIELD = 'graphic';

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): GraphicUploads $uploads Takes an upload.
	 * @param Closure(): OwnGraphics    $own     Reads and deletes one, for whoever may.
	 * @param Closure(): RateLimit      $limit   The builder's rate limit.
	 * @param Closure(): GraphicTerms   $terms   The shop's limits, for the words.
	 */
	public function __construct( private Closure $uploads, private Closure $own, private Closure $limit, private Closure $terms ) {}

	/**
	 * Add the hooks.
	 *
	 * @since 1.9.0
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'rest_post_dispatch', array( $this, 'headers' ), 10, 3 );
		add_filter( 'rest_pre_serve_request', array( $this, 'serve' ), 10, 4 );
	}

	/**
	 * Register the routes.
	 *
	 * @since 1.9.0
	 */
	public function routes(): void {
		register_rest_route(
			RestNamespace::NAME,
			'/graphics',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'upload' ),
				// Anyone may upload: a guest's graphic is theirs by their session. The nonce is checked in the callback.
				'permission_callback' => '__return_true',
				'args'                => array(),
			)
		);
		register_rest_route(
			RestNamespace::NAME,
			'/graphics/(?P<token>[0-9a-f]{32})',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'read' ),
					// Its owner and staff alone, checked in the callback, so anyone else is told it is not there (404).
					'permission_callback' => '__return_true',
					'args'                => self::token(),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'delete' ),
					// As above; the nonce too.
					'permission_callback' => '__return_true',
					'args'                => self::token(),
				),
			)
		);
	}

	/**
	 * Take an upload.
	 *
	 * @since 1.9.0
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function upload( WP_REST_Request $request ) {
		$refused = self::nonce( $request ) ?? LimitAnswer::past( ( $this->limit )(), $request );
		if ( null !== $refused ) {
			return $refused;
		}
		$file  = Cast::map( $request->get_file_params()[ self::FIELD ] ?? null );
		$path  = Cast::str( $file['tmp_name'] ?? null );
		$error = Cast::int( $file['error'] ?? null, UPLOAD_ERR_NO_FILE );
		$bytes = UPLOAD_ERR_OK === $error && '' !== $path && is_file( $path ) ? Cast::int( filesize( $path ) ) : 0;
		try {
			$graphic = ( $this->uploads )()->upload( $path, $bytes );
		} catch ( GraphicRefused $refused ) {
			return new WP_Error( $refused->reason->value, GraphicWords::refused( $refused->reason, ( $this->terms )()->limits() ), array( 'status' => GraphicWords::status( $refused->reason ) ) );
		}
		return new WP_REST_Response( self::details( $graphic ), 201 );
	}

	/**
	 * Serve a graphic's file.
	 *
	 * @since 1.9.0
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function read( WP_REST_Request $request ) {
		$found = ( $this->own )()->served( Cast::str( $request['token'] ) );
		if ( null === $found ) {
			return self::missing();
		}
		$response = new WP_REST_Response( $found['bytes'], 200 );
		$response->set_headers(
			array(
				'Content-Type'            => $found['graphic']->type->value,
				'Content-Length'          => (string) strlen( $found['bytes'] ),
				'Content-Disposition'     => 'inline; filename="' . $found['graphic']->fileName() . '"',
				'X-Content-Type-Options'  => 'nosniff',
				'Content-Security-Policy' => "default-src 'none'; sandbox",
			)
		);
		return $response;
	}

	/**
	 * Delete the shopper's own graphic.
	 *
	 * @since 1.9.0
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function delete( WP_REST_Request $request ) {
		$refused = self::nonce( $request );
		if ( null !== $refused ) {
			return $refused;
		}
		return ( $this->own )()->delete( Cast::str( $request['token'] ) ) ? new WP_REST_Response( null, 204 ) : self::missing();
	}

	/**
	 * Keep every answer of the routes out of caches and out of search.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $response The response.
	 * @param mixed $server   The server.
	 * @param mixed $request  The request.
	 * @return mixed
	 */
	public function headers( mixed $response, mixed $server, mixed $request ): mixed {
		unset( $server );
		if ( $response instanceof WP_HTTP_Response && $request instanceof WP_REST_Request && self::ours( $request ) ) {
			$response->header( 'Cache-Control', 'private, no-store' );
			$response->header( 'X-Robots-Tag', 'noindex' );
		}
		return $response;
	}

	/**
	 * Send a graphic's bytes as they are, where the REST server would write its answer as JSON. Its headers are sent by
	 * then (wp-includes/rest-api/class-wp-rest-server.php, `serve_request()`).
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $served  Whether the answer was sent.
	 * @param mixed $result  The answer.
	 * @param mixed $request The request.
	 * @param mixed $server  The server.
	 */
	public function serve( mixed $served, mixed $result, mixed $request, mixed $server ): mixed {
		unset( $server );
		if ( true === $served || ! $result instanceof WP_HTTP_Response || ! $request instanceof WP_REST_Request || 'GET' !== $request->get_method() || 200 !== $result->get_status() || ! self::ours( $request ) ) {
			return $served;
		}
		$bytes = $result->get_data();
		if ( ! is_string( $bytes ) ) {
			return $served;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- An image's bytes, re-encoded by the image editor and sent with its own type, nosniff and a policy that runs nothing.
		echo $bytes;
		return true;
	}

	/**
	 * The graphic's details, as the route answers an upload.
	 *
	 * @param Graphic $graphic The graphic.
	 * @return array{token: string, type: string, width: int, height: int, bytes: int, uploaded: string, url: string}
	 */
	private static function details( Graphic $graphic ): array {
		return array(
			'token'    => $graphic->token,
			'type'     => $graphic->type->value,
			'width'    => $graphic->width,
			'height'   => $graphic->height,
			'bytes'    => $graphic->bytes,
			'uploaded' => str_replace( ' ', 'T', Moment::write( $graphic->uploaded ) ) . 'Z',
			'url'      => rest_url( RestNamespace::NAME . '/graphics/' . $graphic->token ),
		);
	}

	/**
	 * The refusal of a request without the route's nonce, or null.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private static function nonce( WP_REST_Request $request ): ?WP_Error {
		$nonce = sanitize_text_field( Cast::str( $request->get_header( 'X-CBuild-Nonce' ) ) );
		if ( false !== wp_verify_nonce( $nonce, self::NONCE ) ) {
			return null;
		}
		return new WP_Error( 'cbuild_graphic_nonce', __( 'This page has been open too long. Reload it and try again.', 'creative-skateboard-builder' ), array( 'status' => 403 ) );
	}

	/**
	 * The answer for a graphic that is not there, or not the asker's.
	 */
	private static function missing(): WP_Error {
		return new WP_Error( 'cbuild_no_graphic', __( 'This graphic isn\'t here.', 'creative-skateboard-builder' ), array( 'status' => 404 ) );
	}

	/**
	 * Whether a request is for one of these routes.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private static function ours( WP_REST_Request $request ): bool {
		return 1 === preg_match( '#^/' . RestNamespace::NAME . '/graphics(?:/' . GraphicToken::ROUTE . ')?$#D', $request->get_route() );
	}

	/**
	 * The token's argument.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function token(): array {
		return array(
			'token' => array(
				'type'     => 'string',
				'pattern'  => '^' . GraphicToken::ROUTE . '$',
				'required' => true,
			),
		);
	}
}
