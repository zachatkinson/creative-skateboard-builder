<?php
/**
 * The state route.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Rest;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Look\ShelfSort;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Front\KitAddress;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\Phases;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Service\ShelfQuery;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PublicPost;
use Throwable;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `GET cbuild/v1/kits/<id>/state`: the state of a build of a kit, for the builder's script and for anything else
 * that asks (spec: How it fits; Security). Public and read-only. It holds no rule of its own: the service works the
 * state out and `Front\StateAnswer` writes it down.
 *
 * - **What it takes** is checked twice: WordPress holds the arguments against their schema before this class runs,
 *   and the callback then holds the slot keys against the kit's own, which no schema written ahead can know.
 * - **A kit a visitor may not see** (a draft, a private one, one behind a password, or no kit at all) is answered as
 *   one that is not there, in the same words, so the route says nothing of what the shop has not published.
 * - **The limit comes first** in the callback, so a request over it costs a count and nothing else.
 * - **The language asked for** is switched to once the limit is passed and switched back whatever follows, so a
 *   refusal is in it too. WordPress switches only to a language the site has installed.
 * - **Never kept by a cache:** every answer of the route, a refusal included, says `no-store`.
 * - **A failure it did not expect** is answered `cbuild_unavailable`, a 500 in the language asked for, and logged
 *   once an hour for each kit (S12-9, D-1120). A build the shop's currency cannot price keeps its own answer.
 *
 * @since 0.4.0
 */
final class StateRoute implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 0.4.0
	 *
	 * @param Kits|Closure(): Kits               $kits   The shop's kits, or from 1.7.0 what reads them when the route is asked (S12-8).
	 * @param Closure(): BuildState              $state  Works a build's state out.
	 * @param Closure(): StateAnswer             $writer Writes it down.
	 * @param Closure(): RateLimit               $limit  The rate limit.
	 * @param Closure(): Cart                    $cart   The cart, for the shopper it knows.
	 * @param Closure(): Builder                 $builder What the builder shows, for a build link.
	 * @param BuilderPlace                       $place   Which page holds which kit's builder.
	 * @param (Closure(): ComposedPictures)|null $pictures Asks for a review's picture, where its link is offered; none in tests that leave it out.
	 * @param Clock|null                         $clock    Times an answer for a shop manager's Server-Timing header (1.1.0); none in tests that leave it out.
	 */
	public function __construct( private Kits|Closure $kits, private Closure $state, private Closure $writer, private Closure $limit, private Closure $cart, private Closure $builder, private BuilderPlace $place, private ?Closure $pictures = null, private ?Clock $clock = null ) {}

	/**
	 * Where each kit's builder is, as its Build tab chose (1.2.0, #113): none in a copy an earlier release's container
	 * built, where `KitAddress::of()` answers with `BuilderUrl::of()` as 1.1.0 did (D-208, C-82).
	 *
	 * @var BuilderAddress|null
	 */
	private ?BuilderAddress $address = null;

	/**
	 * The answer's phases, timed, for a shop manager's Server-Timing header (1.2.0, #125): none in a copy an earlier
	 * release's container built, whose header has the route's time and queries alone.
	 *
	 * @var Phases|null
	 */
	private ?Phases $phases = null;

	/**
	 * Where a failure the route did not expect is logged (1.7.0, S12-9): none in a copy an earlier release's container
	 * built, which answers it all the same.
	 *
	 * @var (Closure(): Logger)|null
	 */
	private ?Closure $logger = null;

	/**
	 * The same, logging a failure it did not expect (S12-9, D-1120). Only this release's container calls it (D-208).
	 * The log is built when a failure first needs it, so the route builds nothing more at boot.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): Logger $logger The plugin's log, when first asked for.
	 */
	public function withLogger( Closure $logger ): self {
		$copy         = clone $this;
		$copy->logger = $logger;
		return $copy;
	}

	/**
	 * The same, telling a shop manager the answer's phases beside the route's time (#125, D-365). Only this release's
	 * container calls it (D-208).
	 *
	 * @since 1.2.0
	 *
	 * @param Phases $phases The answer's phases, as `Front\StateAnswer` times them.
	 */
	public function withPhases( Phases $phases ): self {
		$copy         = clone $this;
		$copy->phases = $phases;
		return $copy;
	}

	/**
	 * The same, sending shoppers to the Builder page each kit's Build tab chose (#113, D-348). Only this release's
	 * container calls it (D-208).
	 *
	 * @since 1.2.0
	 *
	 * @param BuilderAddress $address Where each kit's builder is.
	 */
	public function withAddress( BuilderAddress $address ): self {
		$copy          = clone $this;
		$copy->address = $address;
		return $copy;
	}

	/**
	 * Add the hooks.
	 *
	 * @since 0.4.0
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_filter( 'rest_post_dispatch', array( $this, 'headers' ), 10, 3 );
	}

	/**
	 * Register the route.
	 *
	 * @since 0.4.0
	 */
	public function routes(): void {
		register_rest_route(
			RestNamespace::NAME,
			'/kits/(?P<id>[1-9][0-9]{0,17})/state',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'state' ),
				// Public on purpose: it shows what the kit's page shows, to whoever can see that page.
				'permission_callback' => '__return_true',
				'args'                => self::arguments(),
			)
		);
	}

	/**
	 * The route's arguments, each with its schema, as `BuildArguments` holds them (C-108). Public API: `composer
	 * api:check` holds their names and schemas.
	 *
	 * @since 0.4.0
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function arguments(): array {
		return BuildArguments::all();
	}

	/**
	 * Answer a request.
	 *
	 * @since 0.4.0
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function state( WP_REST_Request $request ) {
		$start   = $this->clock?->now();
		$queries = get_num_queries();
		$this->phases?->forget();
		$answer = $this->limited( $request );
		// The route's own time and queries, to a shop manager alone, so the priming work can be measured on a real
		// host (#90): `cbuild-route` in milliseconds, from the callback's start, and `cbuild-queries`. Then each phase
		// of the answer that ran, in milliseconds, in the order it first ran: the shelf, the cards and the decks'
		// boards (#125, D-365).
		if ( null !== $this->clock && null !== $start && $answer instanceof WP_REST_Response && current_user_can( 'manage_woocommerce' ) ) {
			$timing = sprintf( 'cbuild-route;dur=%.1F, cbuild-queries;desc="%d"', Phases::between( $start, $this->clock->now() ), get_num_queries() - $queries );
			foreach ( $this->phases?->took() ?? array() as $phase => $took ) {
				$timing .= sprintf( ', cbuild-%s;dur=%.1F', $phase, $took );
			}
			$answer->header( 'Server-Timing', $timing );
		}
		return $answer;
	}

	/**
	 * The route's answer, or its refusal past the rate limit, before it is timed.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	private function limited( WP_REST_Request $request ) {
		// Everything said from here on is in the language asked for, the limit's refusal included (S10-4).
		$switched = null !== $request['locale'] && switch_to_locale( Cast::str( $request['locale'] ) );
		try {
			return $this->within( $request );
		} catch ( Throwable $failure ) {
			return $this->unavailable( Cast::int( $request['id'] ), $failure );
		} finally {
			if ( $switched ) {
				restore_previous_locale();
			}
		}
	}

	/**
	 * The answer to a failure the route did not expect: logged once an hour for the failure's class, since a broken
	 * route on a busy builder would otherwise write a line on every pick, and said in plain words, naming nothing of the
	 * failure. The line takes the failure's class and code, never its message, which may quote what a plugin put in it,
	 * a shopper's address among it (SEC-4, D-2030). The mark is not keyed by the kit: the ID is the request's, and may
	 * not have been checked yet, so each ID a visitor named would write a row of its own (SEC-7, D-1766). The line still
	 * names the kit.
	 *
	 * @param int       $kit     The kit asked about.
	 * @param Throwable $failure What failed.
	 */
	private function unavailable( int $kit, Throwable $failure ): WP_Error {
		$this->logger?->__invoke()->hourly(
			'route_' . md5( $failure::class ),
			Logger::ERROR,
			'The state route could not answer.',
			array(
				'kit'   => $kit,
				'class' => $failure::class,
				'code'  => $failure->getCode(),
			)
		);
		return BuildArguments::unavailable();
	}

	/**
	 * The answer, or the refusal of a request past the limit.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	private function within( WP_REST_Request $request ) {
		// The two options every answer reads that WordPress does not load with the rest: the plugin's settings, which
		// the limit reads first, and the My account page's ID, which the review's Sign in links (D-1664). One query.
		wp_prime_option_caches( array( Options::SETTINGS, 'woocommerce_myaccount_page_id' ) );
		$limit  = ( $this->limit )();
		$header = $limit->header();
		// The connection's own address, which counts requests and is never kept (Service\RateLimit). The route's answers
		// say no-store, so no cache stands between the address and the count.
		// phpcs:ignore WordPressVIPMinimum.Variables.ServerVariables.UserControlledHeaders, WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___SERVER__REMOTE_ADDR__ -- read as an address or not at all, and only to count.
		$remote = filter_var( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ), FILTER_VALIDATE_IP );
		$wait   = $limit->wait(
			false === $remote ? '' : $remote,
			'' === $header ? '' : sanitize_text_field( Cast::str( $request->get_header( $header ) ) )
		);
		if ( $wait > 0 ) {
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
		return $this->answer( $request );
	}

	/**
	 * The answer to a request within the limit.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	private function answer( WP_REST_Request $request ) {
		$id      = Cast::int( $request['id'] );
		$missing = BuildArguments::noKit();
		if ( ! $this->kits()->isPublic( $id ) ) {
			return $missing;
		}
		// The prices are for the shopper the cart will charge, where tax goes by where they are (issue #27).
		( $this->cart )()->shopper();
		if ( null !== $request['cbuild'] ) {
			return $this->link( $id, $request );
		}
		$picks    = Cast::map( $request['picks'] );
		$previous = null === $request['previous'] ? null : Cast::map( $request['previous'] );
		$step     = null === $request['step'] ? null : Cast::str( $request['step'] );
		// A slot the kit does not have is refused before anything is worked out: the kit alone is read for it. A kit
		// that does not read is left to the state service, which logs it.
		$refused = BuildArguments::unknownSlot( $this->kits()->kit( $id ), ...array_keys( $picks ), ...array_keys( $previous ?? array() ), ...( null === $step ? array() : array( $step ) ) );
		if ( null !== $refused ) {
			return $refused;
		}
		try {
			$state = ( $this->state )()->of( $id, $picks, $previous, $step, null === $request['assembly'] ? null : Cast::bool( $request['assembly'] ) );
		} catch ( InvalidMoney ) {
			return BuildArguments::noPrice();
		}
		if ( null === $state ) {
			return $missing;
		}
		return new WP_REST_Response( ( $this->writer )()->of( $state, null, self::shelf( $request ) ?? new ShelfQuery() ) );
	}

	/**
	 * The answer to a build link: what the page would show for it, the view among it (D-148).
	 *
	 * @param int                                   $id      The kit, which a visitor may see.
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	private function link( int $id, WP_REST_Request $request ) {
		foreach ( array( 'picks', 'previous', 'step', 'assembly' ) as $argument ) {
			if ( null !== $request[ $argument ] ) {
				return new WP_Error(
					'rest_invalid_param',
					/* translators: %s: the argument's name, such as picks. */
					sprintf( __( 'A build link takes the place of %s: send one or the other.', 'creative-skateboard-builder' ), $argument ),
					array( 'status' => 400 )
				);
			}
		}
		try {
			$link  = BuildLink::read( $request['cbuild'] );
			$shelf = self::shelf( $request );
			$shown = ( $this->builder )()->show( $id, null === $shelf ? $link : $link->shelved( $shelf ), $this->base( $id, Cast::int( $request['page'] ) ) );
		} catch ( InvalidMoney ) {
			return BuildArguments::noPrice();
		}
		if ( null === $shown ) {
			return BuildArguments::noKit();
		}
		if ( null !== $this->pictures ) {
			( $this->pictures )()->offered( $shown['state'] );
		}
		return new WP_REST_Response( $shown['answer'] + array( 'view' => $shown['view'] ) );
	}

	/**
	 * What the request asks of the step's shelf, or null where it sends none of the shelf's arguments. The schema
	 * has checked each; a search is read as a link's is.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private static function shelf( WP_REST_Request $request ): ?ShelfQuery {
		if ( null === $request['width'] && null === $request['chips'] && null === $request['q'] && null === $request['sort'] && null === $request['from'] ) {
			return null;
		}
		$read = BuildLink::read(
			array(
				'_q'     => $request['q'],
				'_chips' => $request['chips'],
			)
		)->shelf;
		return new ShelfQuery(
			null === $request['width'] ? '' : Cast::str( $request['width'] ),
			$read->chips,
			$read->query,
			null === $request['sort'] ? ShelfSort::Recommended->value : Cast::str( $request['sort'] ),
			Cast::int( $request['from'] )
		);
	}

	/**
	 * The address of the page the builder is on, with no build in it: the post named, where a visitor may see it and
	 * it holds the kit's Builder block, and otherwise where the kit's builder is.
	 *
	 * @param int $kit  The kit.
	 * @param int $page The post the request names, or 0.
	 */
	private function base( int $kit, int $page ): string {
		$post = $page > 0 && $kit !== $page ? get_post( $page ) : null;
		// Any visitor's page, by the rule the Build tab's page list keeps: a page this visitor has unlocked is still
		// locked to whoever the build's link is sent to (SEC-7, D-2032).
		if ( null !== $post && PublicPost::is( $post ) && $this->place->holds( $post->ID, $kit ) ) {
			return (string) get_permalink( $post );
		}
		return KitAddress::of( $this->address, $kit );
	}

	/**
	 * Keep every answer of the route out of caches and out of search: stock and prices move.
	 *
	 * @since 0.4.0
	 *
	 * @param mixed $response The response.
	 * @param mixed $server   The server.
	 * @param mixed $request  The request.
	 * @return mixed
	 */
	public function headers( mixed $response, mixed $server, mixed $request ): mixed {
		if ( $response instanceof WP_REST_Response && $request instanceof WP_REST_Request && 1 === preg_match( '#^/' . RestNamespace::NAME . '/kits/[^/]+/state$#', $request->get_route() ) ) {
			$response->header( 'Cache-Control', 'no-store' );
			$response->header( 'X-Robots-Tag', 'noindex' );
		}
		return $response;
	}

	/**
	 * The shop's kits, read at the first ask.
	 */
	private function kits(): Kits {
		if ( $this->kits instanceof Closure ) {
			$this->kits = ( $this->kits )();
		}
		return $this->kits;
	}
}
