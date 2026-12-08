<?php
/**
 * The plugin's REST answers are kept out of caches and search by one filter.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\RestNamespace;
use CreativeBranding\SkateboardBuilder\Container;
use CreativeBranding\SkateboardBuilder\Scope;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WP_REST_Request;
use WP_REST_Response;

/**
 * The DRY/SOLID audit's COH-B4-5 (D-2287): the graphics' no-store filter was hooked by both graphics routes, and the
 * state route had its own. One filter, hooked once, keeps each route's answers out of caches and search.
 */
final class PrivateAnswersTest extends IntegrationTestCase {

	/**
	 * The REST server as it was before this test, with the plugin's own routes on it.
	 *
	 * @var mixed
	 */
	private mixed $server = null;

	public function set_up(): void {
		parent::set_up();
		$this->server = $GLOBALS['wp_rest_server'] ?? null;
	}

	public function tear_down(): void {
		// The routes this test's own container registered leave with its server, and the server that was comes back:
		// the plugin's container hands its routes out once, so a server built anew would have none (D-2287).
		$GLOBALS['wp_rest_server'] = $this->server;
		parent::tear_down();
	}

	public function test_one_filter_of_the_plugins_keeps_its_answers_out_of_caches_and_search(): void {
		global $wp_filter;
		unset( $wp_filter['rest_post_dispatch'] );
		$GLOBALS['wp_rest_server'] = null;
		// A container of its own: the plugin's has handed its hookables out already.
		foreach ( ( new Container() )->hookablesFor( Scope::Rest ) as $hookable ) {
			self::assertInstanceOf( Hookable::class, $hookable );
			$hookable->register();
		}
		$ours = 0;
		foreach ( $wp_filter['rest_post_dispatch']->callbacks ?? array() as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = $callback['function'];
				$owner    = is_array( $function ) ? ( is_object( $function[0] ) ? $function[0]::class : (string) $function[0] ) : ( is_string( $function ) ? $function : '' );
				$ours    += str_starts_with( $owner, 'CreativeBranding\\SkateboardBuilder\\' ) ? 1 : 0;
			}
		}
		self::assertSame( 1, $ours, 'one filter, hooked once' );

		// The routes' paths are literal where they are registered, for the API snapshot, and are GraphicAnswers' (COH-12).
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, to build the routes.
		do_action( 'rest_api_init', rest_get_server() );
		$routes = array_keys( rest_get_server()->get_routes( RestNamespace::NAME ) );
		$one = GraphicAnswers::UPLOADS . '/(?P<token>' . GraphicToken::ROUTE . ')';
		foreach ( array( GraphicAnswers::UPLOADS, $one, $one . GraphicAnswers::PLACEMENT, GraphicAnswers::UPLOADS . GraphicAnswers::PLACEMENT ) as $path ) {
			self::assertContains( '/' . RestNamespace::NAME . $path, $routes, $path );
		}

		$say = static function ( string $route ): array {
			$answer = apply_filters( 'rest_post_dispatch', new WP_REST_Response( null, 200 ), rest_get_server(), new WP_REST_Request( 'GET', $route ) );
			self::assertInstanceOf( WP_REST_Response::class, $answer );
			$headers = $answer->get_headers();
			return array( $headers['Cache-Control'] ?? null, $headers['X-Robots-Tag'] ?? null );
		};
		self::assertSame( array( 'no-store', 'noindex' ), $say( '/cbuild/v1/kits/12/state' ) );
		self::assertSame( array( 'private, no-store', 'noindex' ), $say( '/cbuild/v1/graphics' ) );
		self::assertSame( array( 'private, no-store', 'noindex' ), $say( '/cbuild/v1/graphics/' . str_repeat( 'ab', 16 ) ) );
		self::assertSame( array( 'private, no-store', 'noindex' ), $say( '/cbuild/v1/graphics/' . str_repeat( 'ab', 16 ) . '/placement' ) );
		self::assertSame( array( 'private, no-store', 'noindex' ), $say( '/cbuild/v1/graphics/placement' ) );
		self::assertSame( array( null, null ), $say( '/cbuild/v1/graphics/nottoken' ), 'no route of ours' );
		self::assertSame( array( null, null ), $say( '/wp/v2/posts' ), 'another\'s route' );
	}
}
