<?php
/**
 * A signed-in shopper's graphic, through WordPress's own cookie authentication.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\GraphicBody;
use CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce;
use CreativeBranding\SkateboardBuilder\Rest\GraphicRoute;
use CreativeBranding\SkateboardBuilder\Rest\PlacementRoute;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\ServesGraphics;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

/**
 * M19's audit, #1 and #9: the route tests set the current user by hand, so they skipped the path a signed-in browser
 * takes. Here each request starts as WordPress starts one: no user, the browser's logged-in cookie, WordPress's
 * `determine_current_user` and then `rest_authentication_errors`, whose `rest_cookie_check_errors()` keeps the user
 * only with a `wp_rest` nonce (wp-includes/rest-api.php:1250 in WordPress 7.2, :1134 in 7.1.5; D-2399). The store sends the nonce in
 * `X-WP-Nonce` (D-2158). An image element sends no header, and from 1.10.0 its address carries no `wp_rest` nonce: it
 * carries one made for reading that graphic alone, `nonce`, under which the route itself reads the cookie for the read
 * (the release audit's SEC-10, D-2876).
 */
final class GraphicSignedInTest extends CartTestCase {

	use PlacesGraphics;
	use ServesGraphics;

	/** The shopper's graphic. */
	private const TOKEN = 'cccccccccccccccccccccccccccccccc';

	private int $shopper;

	/**
	 * The request's method before the test, put back after it.
	 */
	private mixed $method = null;

	public function set_up(): void {
		parent::set_up();
		$this->service( GraphicRoute::class )->register();
		// Every route's answers kept out of caches by one filter (D-2287).
		$this->service( \CreativeBranding\SkateboardBuilder\Rest\PrivateAnswers::class )->register();
		$this->service( PlacementRoute::class )->register();
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, to build the routes.
		do_action( 'rest_api_init', rest_get_server() );
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		wp_set_current_user( 0 );
		WC()->session->set( GraphicKeys::PLACED, null );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
		// The capture `streamed()` opens is kept (PERF-9, D-2301).
		$this->keepBuffers();
		$this->shopper = self::factory()->user->create(
			array(
				'role'       => 'customer',
				'user_email' => 'shopper+4@example.com',
			)
		);
		$this->graphic( self::TOKEN, GraphicOwner::signedIn( $this->shopper )->key, 2550, 9600 );
		copy( __DIR__ . '/../Fixtures/graphics/plain.png', (string) $this->service( GraphicFiles::class )->path( self::TOKEN . '.png' ) );
		// A request has a method, which WordPress reads to check the cookie; a test before may have taken it away.
		$this->method               = $_SERVER['REQUEST_METHOD'] ?? null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- Kept to put back.
		$_SERVER['REQUEST_METHOD'] = 'GET';
		// The browser's cookie, as WordPress set it when the shopper signed in.
		$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $this->shopper, $this->service( Clock::class )->now()->getTimestamp() + HOUR_IN_SECONDS, 'logged_in' );
	}

	public function tear_down(): void {
		global $wp_rest_auth_cookie;
		$this->service( GraphicFiles::class )->delete( self::TOKEN . '.png' );
		$this->releaseBuffers();
		unset( $_COOKIE[ LOGGED_IN_COOKIE ], $_SERVER['HTTP_X_WP_NONCE'], $_GET['_wpnonce'], $_REQUEST['_wpnonce'] );
		$wp_rest_auth_cookie = null;
		WC()->session->set( GraphicKeys::PLACED, null );
		wp_set_current_user( 0 );
		if ( null === $this->method ) {
			unset( $_SERVER['REQUEST_METHOD'] );
		} else {
			$_SERVER['REQUEST_METHOD'] = $this->method;
		}
		parent::tear_down();
	}

	public function test_a_signed_in_shopper_places_their_graphic_and_loads_its_image_through_the_cookie(): void {
		$rest = $this->as( fn (): string => wp_create_nonce( 'wp_rest' ) );

		// The store's request, the nonce in X-WP-Nonce (D-2158): WordPress keeps the shopper.
		self::assertTrue( $this->started( array( 'HTTP_X_WP_NONCE' => $rest ) ) );
		self::assertSame( $this->shopper, get_current_user_id() );
		$placed = $this->placed();
		self::assertSame( 200, $placed->get_status(), (string) wp_json_encode( $placed->get_data() ) );
		$query = self::query( $placed->get_data()['src'] ?? null );
		// SEC-10 (D-2876): the address carries nothing that signs any other request of the shopper's.
		self::assertArrayNotHasKey( '_wpnonce', $query, 'no REST nonce in an address' );
		$image = $query[ GraphicReadNonce::PARAM ] ?? null;
		self::assertIsString( $image );
		self::assertFalse( $this->as( static fn () => wp_verify_nonce( $image, 'wp_rest' ) ), 'it is no REST nonce' );
		self::assertSame( 1, $this->as( static fn () => wp_verify_nonce( $image, GraphicReadNonce::action( self::TOKEN ) ) ), 'it is the shopper\'s, for this graphic\'s read' );

		// The browser loads the image at that address, signed in. WordPress reads the request as no one's, as it does
		// any with the cookie and no REST nonce; the route reads the cookie for the read alone, and the image is theirs.
		self::assertTrue( $this->started( array() ) );
		self::assertSame( 0, get_current_user_id() );
		$read = self::dispatched( $this->reading( self::TOKEN, $image ) );
		self::assertSame( 200, $read->get_status() );
		self::assertStringStartsWith( "\x89PNG", $this->streamed( $read, self::TOKEN ) );
		self::assertSame( 0, get_current_user_id(), 'and the request is no one\'s again once it is read' );

		// An address a page made before the update still carries the REST nonce, and is read as before.
		self::assertTrue( $this->started( array(), $rest ) );
		self::assertSame( $this->shopper, get_current_user_id() );
		self::assertSame( 200, self::dispatched( new WP_REST_Request( 'GET', '/cbuild/v1/graphics/' . self::TOKEN ) )->get_status() );
		self::assertSame( $this->shopper, get_current_user_id(), 'a user WordPress kept is left as they are' );
	}

	public function test_without_its_nonce_or_with_another_graphics_or_another_shoppers_the_image_is_not_there(): void {
		// The fault D-2158 fixed: a request with the cookie and no nonce is read as no one, so the shopper's graphic is
		// not there for it.
		self::assertTrue( $this->started( array() ) );
		self::assertSame( 0, get_current_user_id() );
		self::assertSame( 404, $this->placed()->get_status() );
		self::assertSame( 404, self::dispatched( $this->reading( self::TOKEN, null ) )->get_status(), 'no nonce' );

		// A nonce of the shopper's own for another graphic reads nothing of this one.
		$other = $this->as( static fn (): string => GraphicReadNonce::of( str_repeat( 'd', 32 ) ) );
		self::assertSame( 404, self::dispatched( $this->reading( self::TOKEN, $other ) )->get_status(), 'another graphic\'s nonce' );
		self::assertSame( 0, get_current_user_id() );

		// Nor does a nonce made for no one, or for another account: 404, as a graphic that is not there, never 403.
		self::assertSame( 404, self::dispatched( $this->reading( self::TOKEN, GraphicReadNonce::of( self::TOKEN ) ) )->get_status(), 'a guest\'s nonce' );
		$stranger = self::factory()->user->create( array( 'role' => 'customer' ) );
		wp_set_current_user( $stranger );
		$theirs = GraphicReadNonce::of( self::TOKEN );
		wp_set_current_user( 0 );
		self::assertSame( 404, self::dispatched( $this->reading( self::TOKEN, $theirs ) )->get_status(), 'another account\'s nonce' );

		// The shopper's own nonce with no cookie reads nothing: the nonce alone names no one.
		$mine = $this->as( static fn (): string => GraphicReadNonce::of( self::TOKEN ) );
		unset( $_COOKIE[ LOGGED_IN_COOKIE ] );
		self::assertTrue( $this->started( array() ) );
		self::assertSame( 404, self::dispatched( $this->reading( self::TOKEN, $mine ) )->get_status(), 'no cookie' );

		// A REST nonce made for no one is still refused by WordPress to the signed-in browser, as any is.
		$_COOKIE[ LOGGED_IN_COOKIE ] = wp_generate_auth_cookie( $this->shopper, $this->service( Clock::class )->now()->getTimestamp() + HOUR_IN_SECONDS, 'logged_in' );
		$check                       = $this->started( array(), wp_create_nonce( 'wp_rest' ) );
		self::assertInstanceOf( WP_Error::class, $check );
		self::assertSame( 'rest_cookie_invalid_nonce', $check->get_error_code() );
	}

	/**
	 * An address's query, by name.
	 *
	 * @param mixed $src The address.
	 * @return array<string, mixed>
	 */
	private static function query( mixed $src ): array {
		self::assertIsString( $src );
		$query = array();
		wp_parse_str( (string) wp_parse_url( $src, PHP_URL_QUERY ), $query );
		return $query;
	}

	/**
	 * An image element's request for a graphic.
	 *
	 * @param string      $token The graphic's token.
	 * @param string|null $nonce The read's nonce in the address, or none.
	 * @return WP_REST_Request<array<string, mixed>>
	 */
	private function reading( string $token, ?string $nonce ): WP_REST_Request {
		$request = new WP_REST_Request( 'GET', '/cbuild/v1/graphics/' . $token );
		if ( null !== $nonce ) {
			$request->set_query_params( array( GraphicReadNonce::PARAM => $nonce ) );
		}
		return $request;
	}

	/**
	 * Start a request as WordPress does: no one, then the user the cookie names, then the REST API's checks.
	 *
	 * @param array<string, string> $server The request's headers, as `$_SERVER` holds them.
	 * @param string|null           $nonce  A `_wpnonce` in the address.
	 * @return true|WP_Error What `rest_authentication_errors` answered.
	 */
	private function started( array $server, ?string $nonce = null ): true|WP_Error {
		global $wp_rest_auth_cookie;
		unset( $_SERVER['HTTP_X_WP_NONCE'], $_GET['_wpnonce'], $_REQUEST['_wpnonce'] );
		foreach ( $server as $name => $value ) {
			$_SERVER[ $name ] = $value;
		}
		if ( null !== $nonce ) {
			$_GET['_wpnonce']     = $nonce;
			$_REQUEST['_wpnonce'] = $nonce;
		}
		$wp_rest_auth_cookie = null;
		wp_set_current_user( 0 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, as it starts a request.
		$user = apply_filters( 'determine_current_user', false );
		wp_set_current_user( is_int( $user ) ? $user : 0 );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, as the REST server checks a request.
		$checked = apply_filters( 'rest_authentication_errors', null );
		self::assertTrue( true === $checked || $checked instanceof WP_Error );
		return $checked;
	}

	/**
	 * Something worked out as the shopper, the cookie theirs.
	 *
	 * @template T
	 * @param callable(): T $work The work.
	 * @return T
	 */
	private function as( callable $work ): mixed {
		wp_set_current_user( $this->shopper );
		try {
			return $work();
		} finally {
			wp_set_current_user( 0 );
		}
	}

	/**
	 * Place the shopper's graphic with Fit to deck, as the store does.
	 */
	private function placed(): WP_REST_Response {
		$request = new WP_REST_Request( 'PUT', '/cbuild/v1/graphics/' . self::TOKEN . '/placement' );
		$request->set_param( 'kit', $this->kit );
		$request->set_param( 'deck', $this->parts['deck'] );
		$request->set_param( 'frame', 'fit' );
		$request->set_header( 'X-CBuild-Nonce', wp_create_nonce( GraphicAnswers::NONCE ) );
		return self::dispatched( $request );
	}

	/**
	 * What the REST server writes for a read's answer, through the route's own `serve()` (audit #18, D-2235): the
	 * file's bytes, streamed, and its length as the answer said it.
	 *
	 * @param WP_REST_Response $read  The read's answer.
	 * @param string           $token The graphic's token.
	 */
	private function streamed( WP_REST_Response $read, string $token ): string {
		self::assertInstanceOf( GraphicBody::class, $read->get_data(), 'the answer holds the graphic, not its bytes' );
		self::assertSame( 'null', wp_json_encode( $read->get_data() ), 'and as JSON it is nothing' );
		ob_start();
		$served = $this->service( GraphicRoute::class )->serve( false, $read, new WP_REST_Request( 'GET', '/cbuild/v1/graphics/' . $token ), rest_get_server() );
		$bytes  = (string) ob_get_clean();
		self::assertTrue( $served );
		self::assertSame( (string) strlen( $bytes ), $read->get_headers()['Content-Length'] ?? null );
		return $bytes;
	}

	/**
	 * Dispatch a request as the server would, its headers added.
	 *
	 * @param WP_REST_Request<array<string, mixed>> $request The request.
	 */
	private static function dispatched( WP_REST_Request $request ): WP_REST_Response {
		$server   = rest_get_server();
		$response = apply_filters( 'rest_post_dispatch', rest_ensure_response( $server->dispatch( $request ) ), $server, $request );
		self::assertInstanceOf( WP_REST_Response::class, $response );
		return $response;
	}
}
