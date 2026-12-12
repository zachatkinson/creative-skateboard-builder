<?php
/**
 * The route shoppers' graphics are uploaded, read and deleted through.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\EditorRefused;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SpaceRefused;
use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Service\GraphicReadRate;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Service\OrderGraphics;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\SentFile;
use CreativeBranding\SkateboardBuilder\Words\EditorWords;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use CreativeBranding\SkateboardBuilder\Words\SpaceWords;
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
 * - **`POST /graphics`** takes one file, `graphic`, as a form upload, and the kit's ID, `kit`, with the nonce
 *   `cbuild_graphic` in the `X-CBuild-Nonce` header. It counts against the builder's rate limit, as the state route
 *   does, and the graphics' hourly count, and answers 201 with the graphic's details, or a refusal in words with its
 *   code: 404 where the kit takes no graphic (D-2220).
 * - **`GET /graphics/<token>`** serves the file to the shopper who uploaded it and to staff with `manage_woocommerce`,
 *   with its stored type, `Content-Disposition: inline`, `X-Content-Type-Options: nosniff`, `Cache-Control: private,
 *   no-store` and a policy that runs nothing. It needs no header, so an `<img>` can ask for it: who may see it is
 *   checked from the session, not the request (D-2104). From 1.10.0 a signed-in asker's address carries `nonce`,
 *   good for reading that graphic alone, under which the route reads their cookie itself, in place of the `wp_rest`
 *   nonce WordPress would keep them by (`GraphicReadNonce`, D-2876). With `size=view`, its display copy, WebP where
 *   it was saved as one, which the builder shows; the print file where no copy was saved (D-2297).
 * - **`DELETE /graphics/<token>`** deletes the shopper's own graphic that no order holds, with the nonce.
 *
 * Anyone else, and a token that names nothing, gets 404, never 403, so a token says nothing to whoever guessed it.
 * Each answer says `no-store` and `noindex`. The route holds no rule of its own: the services decide.
 *
 * @since 1.9.0
 */
final class GraphicRoute implements Hookable {

	/**
	 * The form field the file is sent in.
	 *
	 * @since 1.9.0
	 */
	public const string FIELD = 'graphic';

	/**
	 * The `size` a read names to be given the display copy (PERF-3, D-2297).
	 *
	 * @since 1.9.0
	 */
	public const string VIEW = 'view';

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): GraphicUploads $uploads Takes an upload.
	 * @param Closure(): OwnGraphics    $own     Reads and deletes one, for whoever may.
	 * @param Closure(): RateLimit      $limit   The builder's rate limit.
	 * @param Closure(): GraphicTerms   $terms   The shop's limits, for the words.
	 * @param Closure(): SentFiles      $sent    Whether PHP received the file sent (D-2230).
	 * @param Closure(): Logger         $logger  Where a failure the route did not expect is said (D-2284).
	 */
	public function __construct( private Closure $uploads, private Closure $own, private Closure $limit, private Closure $terms, private Closure $sent, private Closure $logger ) {}

	/**
	 * From 1.10.0, an order's graphics for the staff who may see them, built when one is read; none in a copy an
	 * earlier release's container built.
	 *
	 * @var (Closure(): OrderGraphics)|null
	 */
	private ?Closure $orders = null;

	/**
	 * The same, answering staff who may see an order the graphics its lines hold (the release audit's SEC-4, D-2832).
	 * Only this release's container calls it (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): OrderGraphics $orders An order's graphics, built when one is read.
	 */
	public function withOrders( Closure $orders ): self {
		$copy         = clone $this;
		$copy->orders = $orders;
		return $copy;
	}

	/**
	 * From 1.10.0, the reads' own count by address, built when a graphic is read; none in a copy an earlier
	 * release's container built.
	 *
	 * @var (Closure(): GraphicReadRate)|null
	 */
	private ?Closure $reads = null;

	/**
	 * The same, counting each read against its address's minute (the whole pass's ALL-O-15, D-2839). Only this
	 * release's container calls it (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicReadRate $reads The reads' count, built when a graphic is read.
	 */
	public function withReads( Closure $reads ): self {
		$copy        = clone $this;
		$copy->reads = $reads;
		return $copy;
	}

	/**
	 * Add the hooks.
	 *
	 * @since 1.9.0
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'rest_pre_serve_request', array( $this, 'serve' ), 10, 4 );
	}

	/**
	 * Register the routes.
	 *
	 * @since 1.9.0
	 */
	public function routes(): void {
		// Each path literal, as tools/api-surface.php reads the public routes here; PrivateAnswersTest holds each to
		// GraphicAnswers' paths and GraphicToken::ROUTE (D-2287).
		register_rest_route(
			RestNamespace::NAME,
			'/graphics',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => GraphicGuard::around( array( $this, 'upload' ), $this->logger ),
				// Anyone may upload: a guest's graphic is theirs by their session. The nonce is checked in the callback.
				'permission_callback' => '__return_true',
				'args'                => GraphicAnswers::kit(),
			)
		);
		register_rest_route(
			RestNamespace::NAME,
			'/graphics/(?P<token>[0-9a-f]{32})',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => GraphicGuard::around( array( $this, 'read' ), $this->logger ),
					// Its owner and staff alone, checked in the callback, so anyone else is told it is not there (404).
					'permission_callback' => '__return_true',
					'args'                => GraphicAnswers::token() + array(
						// The display copy the builder shows, where one was saved (PERF-3, D-2297).
						'size'                  => array(
							'type' => 'string',
							'enum' => array( self::VIEW ),
						),
						// The nonce for reading this graphic, which an address carries in place of the REST nonce (SEC-10, D-2876).
						GraphicReadNonce::PARAM => array(
							'type' => 'string',
						),
						// The order whose line holds it, from staff who may see that order (SEC-4, D-2832).
						OrderGraphics::ORDER    => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
					),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => GraphicGuard::around( array( $this, 'delete' ), $this->logger ),
					// As above; the nonce too.
					'permission_callback' => '__return_true',
					'args'                => GraphicAnswers::token(),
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
		$limit   = ( $this->limit )();
		$refused = GraphicAnswers::nonce( $request ) ?? LimitAnswer::past( $limit, $request );
		if ( null !== $refused ) {
			return $refused;
		}
		[ $path, $bytes ] = SentFile::of( $request->get_file_params()[ self::FIELD ] ?? null, fn( string $path ): bool => ( $this->sent )()->received( $path ) );
		try {
			$graphic = ( $this->uploads )()->upload( $path, $bytes, Cast::int( $request['kit'] ), Sender::who( $limit->header(), Cast::str( $request->get_header( $limit->header() ) ) ) );
		} catch ( GraphicRefused $refused ) {
			return self::refusal( $refused, ( $this->terms )() );
		} catch ( SpaceRefused ) {
			// The disk would keep less than the shop's margin: HTTP's 507 Insufficient Storage (RFC 4918, 11.5;
			// D-2493, D-2547).
			return LimitAnswer::refusal( SpaceRefused::CODE, SpaceWords::refused(), 507, 0 );
		} catch ( EditorRefused ) {
			// No editor of the site saves the type: the site's, with no Retry-After, as waiting won't help (#294, D-2731).
			return LimitAnswer::refusal( EditorRefused::CODE, EditorWords::refused(), 503, 0 );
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
		// Counted before anything is looked up, so a loop over guessed tokens is answered 429 (ALL-O-15, D-2839).
		$refused = null === $this->reads ? null : LimitAnswer::after( ( $this->reads )()->wait( $this->who( $request ) ) );
		if ( null !== $refused ) {
			return $refused;
		}
		$token = Cast::str( $request['token'] );
		// An image element's request, which WordPress read as no one's, is read as the cookie's user where the address
		// carries their nonce for this graphic (SEC-10, D-2876).
		$found = GraphicReadNonce::reading( Cast::str( $request->get_param( GraphicReadNonce::PARAM ) ), $token, fn (): ?array => $this->found( $token, $request ) );
		if ( null === $found ) {
			return GraphicAnswers::missing();
		}
		// The graphic, not its bytes: `serve()` writes its file out as the answer goes (audit #18, D-2235).
		$response = new WP_REST_Response( new GraphicBody( $found['graphic'], $found['file'] ), 200 );
		$response->set_headers(
			array(
				'Content-Type'            => $found['type'],
				'Content-Length'          => (string) $found['size'],
				'Content-Disposition'     => 'inline; filename="' . $found['file'] . '"',
				'X-Content-Type-Options'  => 'nosniff',
				'Content-Security-Policy' => "default-src 'none'; sandbox",
			)
		);
		return $response;
	}

	/**
	 * The graphic's file for whoever asks: its owner, or staff who may see the order they ask on behalf of.
	 *
	 * @param string                                $token   The graphic's token.
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return array{graphic: Graphic, file: string, type: string, size: int}|null
	 */
	private function found( string $token, WP_REST_Request $request ): ?array {
		$view  = self::VIEW === $request->get_param( 'size' );
		$found = ( $this->own )()->served( $token, $view );
		if ( null === $found && null !== $this->orders ) {
			// Staff who may see an order ask on its behalf, and find the graphics its lines hold alone (SEC-4, D-2832).
			$found = ( $this->orders )()->served( $token, Cast::int( $request->get_param( OrderGraphics::ORDER ) ), $view );
		}
		return $found;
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
		// Counted as an upload is, against the shop's rate limit, once the nonce holds (ALL-O-15, D-2839).
		$refused = GraphicAnswers::nonce( $request ) ?? LimitAnswer::past( ( $this->limit )(), $request );
		if ( null !== $refused ) {
			return $refused;
		}
		return ( $this->own )()->delete( Cast::str( $request['token'] ) ) ? new WP_REST_Response( null, 204 ) : GraphicAnswers::missing();
	}

	/**
	 * What the request's sender is counted as, by the header the shop's rate limit reads.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private function who( WP_REST_Request $request ): string {
		$header = ( $this->limit )()->header();
		return Sender::who( $header, Cast::str( $request->get_header( $header ) ) );
	}

	/**
	 * Send a graphic's bytes as they are, read from its file as they go, where the REST server would write its answer as
	 * JSON. Its headers are sent by then (wp-includes/rest-api/class-wp-rest-server.php, `serve_request()`).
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
		if ( true === $served || ! $result instanceof WP_HTTP_Response || ! $request instanceof WP_REST_Request || 'GET' !== $request->get_method() || 200 !== $result->get_status() || ! GraphicAnswers::ours( $request ) ) {
			return $served;
		}
		$body = $result->get_data();
		// An image's bytes, re-encoded by the image editor and sent with its own type, nosniff and a policy that runs
		// nothing. A file deleted since `read()` found it sends nothing, and its length says so to the browser.
		if ( ! $body instanceof GraphicBody ) {
			return $served;
		}
		( $this->own )()->send( $body->graphic, $body->file );
		return true;
	}

	/**
	 * A refused upload's answer: its code, its words and its status, and how long to wait where waiting helps.
	 *
	 * @param GraphicRefused $refused Why.
	 * @param GraphicTerms   $terms   The shop's limits, for the words.
	 */
	private static function refusal( GraphicRefused $refused, GraphicTerms $terms ): WP_REST_Response {
		return LimitAnswer::refusal( $refused->reason->value, GraphicWords::refused( $refused->reason, $terms->limits() ), GraphicAnswers::status( $refused->reason ), $refused->wait );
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
			'url'      => rest_url( RestNamespace::NAME . GraphicAnswers::UPLOADS . '/' . $graphic->token ),
		);
	}
}
