<?php
/**
 * The editor's route: where a shopper's graphic sits on the deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use Closure;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtView;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\PlacementRate;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `cbuild/v1/graphics` for the editor (spec: The editor (A2), The server decides), each with the nonce of
 * `cbuild_graphic` in `X-CBuild-Nonce` (D-2104):
 *
 * - **`PUT /graphics/<token>/placement`** takes the kit, the deck and either `at`, the placement as four whole numbers
 *   (`Placement`), or `frame`, `fit`, `fill` or `reset`. The server keeps the placement on the deck, works out the
 *   resolution at print size and the safe area itself, keeps it with the visit and answers the editor's view
 *   (`ArtView`). A graphic that is not the asker's, a deck that is not the kit's or takes none, and a kit whose switch
 *   is off all answer 404.
 * - **`DELETE /graphics/placement?kit=<id>`** takes the graphic off the kit's deck; the graphic stays uploaded.
 *
 * Neither counts against the builder's rate limit: no image is read or written, and a drag sends a placement every
 * 150 ms. A placement counts against its own, `Service\PlacementRate`, and past it is answered 429 `cbuild_rate_limited`
 * with `Retry-After`, as the state route's (audit #18, D-2235).
 *
 * @since 1.9.0
 */
final class PlacementRoute implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): ArtPlacing    $placing Places a graphic.
	 * @param Closure(): RateLimit     $limit   The builder's rate limit: the trusted proxy header's name, and Remove's count.
	 * @param Closure(): PlacementRate $rate    The placements' own count.
	 * @param Closure(): Logger        $logger  Where a failure the route did not expect is said (D-2284).
	 */
	public function __construct( private Closure $placing, private Closure $limit, private Closure $rate, private Closure $logger ) {}

	/**
	 * Add the hooks.
	 *
	 * @since 1.9.0
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'rest_post_dispatch', array( $this, 'headers' ), 10, 3 );
	}

	/**
	 * Keep every answer out of caches and out of search, as the graphics' own route does.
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
		return GraphicAnswers::privately( $response, $request );
	}

	/**
	 * Register the routes.
	 *
	 * @since 1.9.0
	 */
	public function routes(): void {
		register_rest_route(
			RestNamespace::NAME,
			'/graphics/(?P<token>[0-9a-f]{32})/placement',
			array(
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => RouteGuard::around( array( $this, 'place' ), $this->logger, 'graphic_route_', 'The graphics route could not answer.' ),
				// Its owner and staff alone, checked by the service, so anyone else is told it is not there (404); the
				// nonce is checked in the callback.
				'permission_callback' => '__return_true',
				'args'                => GraphicAnswers::token() + self::kit() + array(
					'deck'  => array(
						'type'     => 'integer',
						'minimum'  => 1,
						'required' => true,
					),
					'at'    => array(
						'type'    => 'string',
						'pattern' => Placement::PATTERN,
					),
					'frame' => array(
						'type' => 'string',
						'enum' => array_map( static fn( Frame $frame ): string => $frame->value, Frame::cases() ),
					),
				),
			)
		);
		register_rest_route(
			RestNamespace::NAME,
			'/graphics/placement',
			array(
				'methods'             => WP_REST_Server::DELETABLE,
				'callback'            => RouteGuard::around( array( $this, 'remove' ), $this->logger, 'graphic_route_', 'The graphics route could not answer.' ),
				// The shopper's own visit's placement alone is taken off; the nonce is checked in the callback.
				'permission_callback' => '__return_true',
				'args'                => self::kit(),
			)
		);
	}

	/**
	 * Place a graphic and answer the editor's view.
	 *
	 * @since 1.9.0
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function place( WP_REST_Request $request ) {
		$header  = ( $this->limit )()->header();
		$refused = GraphicAnswers::nonce( $request ) ?? LimitAnswer::after( ( $this->rate )()->wait( Sender::who( $header, Cast::str( $request->get_header( $header ) ) ) ) );
		if ( null !== $refused ) {
			return $refused;
		}
		// An `at` the schema let through reads; with none, or a frame sent, the frame decides, Fit to deck by default.
		$frame  = Frame::tryFrom( Cast::str( $request['frame'] ) );
		$how    = null === $frame ? Placement::read( $request['at'] ) ?? Frame::Fit : $frame;
		$placed = ( $this->placing )()->place( Cast::int( $request['kit'] ), Cast::int( $request['deck'] ), Cast::str( $request['token'] ), $how );
		return null === $placed ? GraphicAnswers::missing() : new WP_REST_Response( ArtView::of( $placed ) );
	}

	/**
	 * Take the graphic off a kit's deck.
	 *
	 * @since 1.9.0
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function remove( WP_REST_Request $request ) {
		// Counted against the builder's rate limit, as the plain form's Remove is (COH-B-7, D-2275).
		$refused = GraphicAnswers::nonce( $request ) ?? LimitAnswer::past( ( $this->limit )(), $request );
		if ( null !== $refused ) {
			return $refused;
		}
		( $this->placing )()->remove( Cast::int( $request['kit'] ) );
		return new WP_REST_Response( null, 204 );
	}

	/**
	 * The kit's argument.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function kit(): array {
		return array(
			'kit' => array(
				'type'     => 'integer',
				'minimum'  => 1,
				'required' => true,
			),
		);
	}
}
