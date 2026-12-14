<?php
/**
 * The state route's contract: who may ask, what it takes and what it answers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderUrl;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Plugin;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateRouteCase;
use WP_REST_Request;

/**
 * `GET cbuild/v1/kits/<id>/state` (spec: How it fits; Security): public and GET alone, each answer the published
 * schema's, the argument schema's refusals, a failure answered and logged once, `no-store`, and what a shop manager
 * is told.
 *
 * Through the route, {@see StateRoute}; from StateRouteTest, split by job (D-3466).
 */
final class StateRouteContractTest extends StateRouteCase {

	public function test_the_route_is_public_and_takes_only_a_get(): void {
		$routes = rest_get_server()->get_routes( 'cbuild/v1' );
		$route  = '/cbuild/v1/kits/(?P<id>[1-9][0-9]{0,17})/state';
		self::assertArrayHasKey( $route, $routes );
		self::assertSame( array( 'GET' => true ), $routes[ $route ][0]['methods'] );
		self::assertSame( '__return_true', $routes[ $route ][0]['permission_callback'], 'Said, not left out: WordPress warns of a route with none.' );
		self::assertSame( array( 'id', 'picks', 'previous', 'step', 'assembly', 'locale', 'cbuild', 'page', 'width', 'chips', 'q', 'sort', 'from' ), array_keys( $routes[ $route ][0]['args'] ) );

		wp_set_current_user( 0 );
		self::assertSame( 200, $this->ask()->get_status() );
		$post = new WP_REST_Request( 'POST', '/cbuild/v1/kits/' . $this->kit . '/state' );
		self::assertSame( 404, rest_get_server()->dispatch( $post )->get_status() );

		// An ID is a whole number above nothing that PHP can hold: anything else is no route at all.
		foreach ( array( '0', '-5', '1.5', 'abc', '1234567890123456789' ) as $id ) {
			$answer = rest_get_server()->dispatch( new WP_REST_Request( 'GET', "/cbuild/v1/kits/{$id}/state" ) );
			self::assertSame( 'rest_no_route', $answer->get_data()['code'] ?? null, $id );
		}
	}

	public function test_every_answer_is_the_published_schemas(): void {
		$deck   = $this->parts['deck 8.5'];
		$narrow = $this->parts['truck 139'];

		$empty = $this->answer();
		self::assertSame( 'deck', $empty['step'] );
		self::assertFalse( $empty['ready'] );
		self::assertSame( array( $this->parts['deck 8.0'], $deck ), array_column( $empty['options'], 'id' ) );
		$card = $empty['options'][0]['card'];
		self::assertSame( 'Deck 8.0 & co', $card['name'], 'plain text, for the page to escape' );
		self::assertSame( '$60.00', $card['price'] );
		self::assertSame( get_permalink( $this->parts['deck 8.0'] ), $card['url'] );

		$picked = $this->answer(
			array(
				'picks' => array( 'deck' => (string) $deck ),
				'step'  => 'trucks',
			)
		);
		self::assertSame( 'trucks', $picked['step'] );
		self::assertSame( array( $this->parts['truck 149'] ), array_column( $picked['options'], 'id' ) );
		self::assertSame( array( $narrow ), array_column( $picked['hidden'], 'id' ) );
		self::assertSame( 'The trucks are made for decks from 7.8″ to 8.2″ wide. The deck is 8.5″.', $picked['hidden'][0]['messages'][0]['text'] );
		self::assertSame( '1 part hidden: the trucks are made for another width of deck.', $picked['steps'][1]['groups'][0]['message'] );
		self::assertSame( array( 'amount' => 7000, 'text' => '$70.00' ), $picked['total']['lines'][0]['price'] );
		self::assertSame( 'Deck 8.5', $picked['total']['lines'][0]['name'] );
		self::assertSame( '$70.00', $picked['total']['total']['text'], 'the deck alone: nothing is picked for the shopper (D-213)' );
		self::assertArrayHasKey( 'estimate', $picked['total'] );
		self::assertNull( $picked['total']['estimate'], 'this shop has no wheels, so no complete board to estimate' );

		$changed = $this->answer(
			array(
				'picks'    => array(
					'deck'   => $deck,
					'trucks' => $narrow,
				),
				'previous' => array(
					'deck'   => $this->parts['deck 8.0'],
					'trucks' => $narrow,
				),
			)
		);
		self::assertSame( $narrow, $changed['changes']['changes'][0]['was'] );
		self::assertSame( 'Truck 139', $changed['changes']['changes'][0]['name'] );
		self::assertSame( $this->parts['truck 149'], $changed['changes']['changes'][0]['closest']['id'] );
		self::assertSame( 'part_blocked', $changed['problems'][0]['code'] );

		$refused = $this->answer( array( 'picks' => array( 'deck' => $narrow ) ) );
		self::assertSame( 'part_not_in_slot', $refused['refused'][0]['code'] );
		self::assertSame( $narrow, $refused['refused'][0]['part'] );

		$assembled = $this->answer( array( 'assembly' => 'true' ) );
		self::assertTrue( $assembled['total']['assembly'] );
		self::assertFalse( $this->answer( array( 'assembly' => 'false' ) )['total']['assembly'] );
	}

	// The 1.6.0 audit's S12-9 (D-1120): a throw the route did not expect was a bare 500 with no log line. It is answered
	// `cbuild_unavailable` and logged once, and a build the shop's currency cannot price keeps its own answer.
	public function test_a_failure_the_route_did_not_expect_is_answered_unavailable_and_logged_once(): void {
		$unpriced = static function (): never {
			throw \CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney::because( \CreativeBranding\SkateboardBuilder\Domain\Kit\MoneyError::TooManyDecimals );
		};
		add_filter( 'cbuild_price_context', $unpriced );
		try {
			$refused = $this->ask();
		} finally {
			remove_filter( 'cbuild_price_context', $unpriced );
		}
		self::assertSame( array( 500, 'cbuild_no_price' ), array( $refused->get_status(), $refused->get_data()['code'] ?? null ), 'InvalidMoney keeps its answer' );

		$broken = static function (): never {
			throw new \RuntimeException( 'A plugin of the shop broke.' );
		};
		add_filter( 'cbuild_price_context', $broken );
		\CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$lines = array();
		try {
			$first  = $this->ask();
			$second = $this->ask();
		} finally {
			remove_filter( 'cbuild_price_context', $broken );
		}
		foreach ( array( $first, $second ) as $answer ) {
			self::assertSame( 500, $answer->get_status() );
			self::assertSame( 'cbuild_unavailable', $answer->get_data()['code'] ?? null );
			self::assertSame( 'The builder could not answer just now. Try again in a moment.', $answer->get_data()['message'] ?? null, 'nothing of the failure' );
		}
		$logged = array_values( array_filter( \CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$lines, static fn( string $line ): bool => str_starts_with( $line, 'The state route could not answer.' ) ) );
		self::assertCount( 1, $logged, 'logged once' );
		self::assertStringContainsString( 'RuntimeException', $logged[0] );
		self::assertStringNotContainsString( 'A plugin of the shop broke.', $logged[0], 'the class and the code, not the message (SEC-4)' );
		self::assertSame( 200, $this->ask()->get_status(), 'and answered again once the failure is gone' );
	}

	// The 1.8.0 release audit's SEC-4: a shopper's request logged the failure's message, which may quote what a plugin
	// put in it, an address among it (D-1111, docs/PRIVACY.md). The log takes the class and the code, as MigrationTest's
	// case of a message that quotes an address.
	public function test_a_failure_whose_message_quotes_an_address_logs_its_class_and_code_and_not_the_message(): void {
		$broken = static function (): never {
			throw new \RuntimeException( 'no row for shopper+1@example.com from 203.0.113.7', 28 );
		};
		add_filter( 'cbuild_price_context', $broken );
		\CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$entries = array();
		try {
			$answer = $this->ask();
		} finally {
			remove_filter( 'cbuild_price_context', $broken );
		}
		self::assertSame( 'cbuild_unavailable', $answer->get_data()['code'] ?? null );
		$entries = array_values( array_filter( \CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$entries, static fn( array $entry ): bool => 'The state route could not answer.' === $entry['message'] ) );
		self::assertCount( 1, $entries, 'the failure is logged' );
		self::assertSame( array( \RuntimeException::class, 28 ), array( $entries[0]['context']['class'] ?? null, $entries[0]['context']['code'] ?? null ) );
		self::assertStringNotContainsString( 'example.com', (string) wp_json_encode( $entries[0] ), 'the message stays out of the log' );
	}

	// The release audit's SEC-7: the once-an-hour mark was keyed by the kit ID the request named, before it is checked,
	// so while the route failed each ID asked wrote an options row of its own. It is keyed by the failure's class.
	public function test_a_failure_before_the_kit_is_read_writes_one_mark_whatever_kit_is_named(): void {
		// ALL-Q-4 (D-2962): asked through the route, where the private method was called by reflection and the route's
		// own call was not run. The limit reads the shop's settings before any kit is read, so settings that throw fail
		// each request there: a kit that is not one would otherwise be a 404.
		$broken = static function (): never {
			throw new \RuntimeException( 'The limiter broke.' );
		};
		add_filter( 'pre_option_' . Options::SETTINGS, $broken );
		\CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$lines = array();
		try {
			foreach ( array( 900000001, 900000002, 900000003 ) as $kit ) {
				$answer = $this->ask( array(), $kit );
				self::assertSame( array( 500, 'cbuild_unavailable' ), array( $answer->get_status(), $answer->get_data()['code'] ?? null ), 'failed before the kit was read' );
			}
		} finally {
			remove_filter( 'pre_option_' . Options::SETTINGS, $broken );
		}
		// The marks' rows are counted where transients are options; with a persistent object cache they are in the
		// cache, and the one line logged for three IDs is what shows one mark.
		if ( ! wp_using_ext_object_cache() ) {
			global $wpdb;
			$marks = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE option_name LIKE %s', $wpdb->options, $wpdb->esc_like( '_transient_cbuild_logged_route' ) . '%' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- The test reads the marks' rows.
			self::assertSame( 1, $marks, 'one mark for the failure, not one for each ID a visitor names' );
		}
		$logged = array_values( array_filter( \CreativeBranding\SkateboardBuilder\Tests\Support\LogCollector::$lines, static fn( string $line ): bool => str_starts_with( $line, 'The state route could not answer.' ) ) );
		self::assertCount( 1, $logged );
		self::assertStringContainsString( '900000001', $logged[0], 'the kit asked about stays in the line' );
	}

	// The 1.8.0 release audit's SEC-7, the page half: the route took a page whose password this visitor had typed as
	// where the builder is, while the Build tab's page list (`WpBuilderPosts::isPage()`) never takes a page with a
	// password. One rule now says whether a builder's page is public: published, viewable, and with no password, whoever
	// has typed it, since the answer's links are shared.
	public function test_a_page_with_a_password_is_not_where_the_builder_is_even_once_this_visitor_has_typed_it(): void {
		$this->set_permalink_structure( '' );
		$build = array(
			'deck' => (string) $this->parts['deck 8.5'],
			'step' => 'trucks',
		);
		$page  = self::factory()->post->create(
			array(
				'post_type'     => 'page',
				'post_status'   => 'publish',
				'post_password' => 'secret',
				'post_content'  => '<!-- wp:creative-skateboard-builder/builder {"kit":' . $this->kit . '} /-->',
			)
		);
		require_once ABSPATH . WPINC . '/class-phpass.php';
		$_COOKIE[ 'wp-postpass_' . COOKIEHASH ] = ( new \PasswordHash( 8, true ) )->HashPassword( 'secret' );
		try {
			self::assertFalse( post_password_required( $page ), 'this visitor has typed the password' );
			$answer = $this->answer(
				array(
					'cbuild' => $build,
					'page'   => $page,
				)
			);
		} finally {
			unset( $_COOKIE[ 'wp-postpass_' . COOKIEHASH ] );
		}
		$shown = Plugin::container()->get( Builder::class )->show( $this->kit, BuildLink::read( $build ), BuilderUrl::of( $this->kit ) );
		self::assertNotNull( $shown );
		self::assertSame( json_decode( (string) wp_json_encode( $shown['view'] ), true ), $answer['view'], 'the kit\'s own builder, not the page with a password' );
		self::assertNotContains( array( 'name' => 'page_id', 'value' => (string) $page ), $answer['view']['carry'] );
		self::assertFalse( Plugin::container()->get( \CreativeBranding\SkateboardBuilder\Front\BuilderPlace::class )->opens( $page, $this->kit ), 'nor is it offered on the Build tab' );
	}

	public function test_the_schema_refuses_an_answer_that_is_not_its_own(): void {
		$body = $this->answer();
		unset( $body['total'] );
		self::assertWPError( rest_validate_value_from_schema( $body, self::schema(), 'state' ) );
		$body                = $this->answer();
		$body['options'][0] += array( 'cost' => 1 );
		self::assertWPError( rest_validate_value_from_schema( $body, self::schema(), 'state' ) );
		$body                           = $this->answer();
		$body['total']['total']['text'] = 12;
		self::assertWPError( rest_validate_value_from_schema( $body, self::schema(), 'state' ) );
	}

	/**
	 * @return iterable<string, array{array<string, mixed>, string}>
	 */
	public static function refusals(): iterable {
		yield 'picks that are no map' => array( array( 'picks' => '5' ), 'picks' );
		yield 'a slot key that is no key' => array( array( 'picks' => array( 'Deck' => '5' ) ), 'picks' );
		yield 'a key with a line break' => array( array( 'picks' => array( "deck\n" => '5' ) ), 'picks' );
		yield 'an ID that is no number' => array( array( 'picks' => array( 'deck' => 'five' ) ), 'picks' );
		yield 'an ID of nothing' => array( array( 'picks' => array( 'deck' => '0' ) ), 'picks' );
		yield 'an ID below nothing' => array( array( 'picks' => array( 'deck' => '-4' ) ), 'picks' );
		yield 'an ID that is a list' => array( array( 'picks' => array( 'deck' => array( '5', '6' ) ) ), 'picks' );
		yield 'more picks than a kit can have slots' => array( array( 'picks' => array_fill_keys( array_map( static fn( int $n ): string => "slot_{$n}", range( 1, 21 ) ), '5' ) ), 'picks' );
		yield 'previous picks that are no map' => array( array( 'previous' => 'deck' ), 'previous' );
		yield 'a previous ID that is no number' => array( array( 'previous' => array( 'deck' => '1.5' ) ), 'previous' );
		yield 'a step that is no key' => array( array( 'step' => 'Trucks!' ), 'step' );
		yield 'assembly that is neither' => array( array( 'assembly' => 'perhaps' ), 'assembly' );
		yield 'a locale that is no locale' => array( array( 'locale' => '../fr' ), 'locale' );
		yield 'a locale with a line break' => array( array( 'locale' => "fr_CA\n" ), 'locale' );
		yield 'a search of 101 characters' => array( array( 'q' => str_repeat( 'é', 101 ) ), 'q' );
		yield 'a search that is a list' => array( array( 'q' => array( 'x' ) ), 'q' );
		yield 'a sort of its own' => array( array( 'sort' => 'cheapest' ), 'sort' );
		yield 'a page before the first' => array( array( 'from' => '-1' ), 'from' );
		// The auditor's 1.0.0 minor 8: the shelf lists 500 looks at most, so no page starts past them.
		yield 'a page past the most a step lists' => array( array( 'from' => '501' ), 'from' );
		yield 'a width with no unit' => array( array( 'width' => '8.25' ), 'width' );
		yield 'a width with a line break' => array( array( 'width' => "8in\n" ), 'width' );
		yield 'chips that are no map' => array( array( 'chips' => 'brand' ), 'chips' );
		yield 'a chip group that is no key' => array( array( 'chips' => array( 'Brand' => array( 'x' ) ) ), 'chips' );
		yield 'a chip that is no slug' => array( array( 'chips' => array( 'brand' => array( '<b>' ) ) ), 'chips' );
		yield 'more chips than a group shows' => array( array( 'chips' => array( 'brand' => array_map( static fn( int $n ): string => "b{$n}", range( 1, 21 ) ) ) ), 'chips' );
		yield 'more chip groups than a step shows' => array( array( 'chips' => array_fill_keys( array( 'brand', 'pa_a', 'pa_b', 'pa_c', 'pa_d' ), array( 'x' ) ) ), 'chips' );
	}

	/**
	 * @dataProvider refusals
	 *
	 * @param array<string, mixed> $query The query's arguments.
	 */
	public function test_the_argument_schema_refuses( array $query, string $argument ): void {
		$response = $this->ask( $query );
		self::assertSame( 400, $response->get_status() );
		$body = self::body( $response );
		self::assertSame( 'rest_invalid_param', $body['code'] );
		self::assertSame( array( $argument ), array_keys( $body['data']['params'] ) );
	}

	public function test_a_slot_the_kit_does_not_have_is_refused_wherever_it_is_named(): void {
		foreach ( array(
			array( 'picks' => array( 'sail' => '5' ) ),
			array( 'previous' => array( 'sail' => '5' ) ),
			array( 'step' => 'sail' ),
		) as $query ) {
			$response = $this->ask( $query );
			self::assertSame( 400, $response->get_status(), (string) wp_json_encode( $query ) );
			$body = self::body( $response );
			self::assertSame( 'rest_invalid_param', $body['code'] );
			self::assertSame( 'This kit has no slot called "sail". Start the build again.', $body['message'] );
		}
		// Twenty picks pass the schema, which knows no kit; the kit has seven slots.
		$many = $this->ask( array( 'picks' => array_fill_keys( array_map( static fn( int $n ): string => "slot_{$n}", range( 1, 20 ) ), '5' ) ) );
		self::assertSame( 400, $many->get_status() );
		self::assertSame( 'This kit has no slot called "slot_1". Start the build again.', self::body( $many )['message'] );
	}

	// Claude in Cowork's review of milestone 4, minor 1: the whole state was worked out before the slot was refused.
	public function test_a_slot_the_kit_does_not_have_is_refused_before_the_state_is_worked_out(): void {
		$route = new StateRoute(
			$this->service( Kits::class ),
			static function (): BuildState {
				throw new \LogicException( 'The state was worked out for a slot the kit does not have.' );
			},
			fn (): StateAnswer => $this->service( StateAnswer::class ),
			fn (): RateLimit => $this->service( RateLimit::class ),
			fn (): \CreativeBranding\SkateboardBuilder\Port\Cart => $this->service( \CreativeBranding\SkateboardBuilder\Port\Cart::class ),
			fn (): Builder => $this->service( Builder::class ),
			$this->service( \CreativeBranding\SkateboardBuilder\Front\BuilderPlace::class )
		);
		foreach ( array(
			array( 'picks' => array( 'sail' => '5' ) ),
			array( 'previous' => array( 'sail' => '5' ) ),
			array( 'step' => 'sail' ),
		) as $query ) {
			$request = new WP_REST_Request( 'GET', '/cbuild/v1/kits/' . $this->kit . '/state' );
			$request->set_url_params( array( 'id' => (string) $this->kit ) );
			$request->set_query_params( $query );
			$answer = $route->state( $request );
			self::assertInstanceOf( \WP_Error::class, $answer, (string) wp_json_encode( $query ) );
			self::assertSame( 'rest_invalid_param', $answer->get_error_code() );
		}
	}

	public function test_a_kit_a_visitor_may_not_see_is_answered_as_one_that_is_not_there(): void {
		$none = self::body( $this->ask( array(), 999999 ) );
		self::assertSame( 'cbuild_kit_not_found', $none['code'] );
		self::assertSame( 404, $none['data']['status'] );

		$draft = KitFactory::kit( 'Draft' );
		$draft->set_status( 'draft' );
		$draft->save();
		$private = KitFactory::kit( 'Private' );
		$private->set_status( 'private' );
		$private->save();
		$locked = KitFactory::kit( 'Behind a password' );
		$locked->set_post_password( 'kickflip' );
		$locked->save();
		$broken = KitFactory::kit( 'No slots', array( Options::META_KIT_SLOTS => null ) );

		// Even to someone who could read the draft in wp-admin: the route has one answer for everyone.
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		foreach ( array( $draft->get_id(), $private->get_id(), $locked->get_id(), $broken->get_id(), $this->parts['deck 8.5'] ) as $id ) {
			$response = $this->ask( array(), $id );
			self::assertSame( 404, $response->get_status(), "Product {$id}." );
			self::assertSame( $none, self::body( $response ), 'The same words as for no product at all.' );
		}
	}

	public function test_every_answer_of_the_route_is_kept_out_of_caches_and_out_of_search(): void {
		foreach ( array(
			200 => $this->ask(),
			400 => $this->ask( array( 'step' => 'Trucks!' ) ),
			404 => $this->ask( array(), 999999 ),
		) as $status => $response ) {
			self::assertSame( $status, $response->get_status() );
			self::assertSame( 'no-store', $response->get_headers()['Cache-Control'] ?? null, "A {$status}." );
			self::assertSame( 'noindex', $response->get_headers()['X-Robots-Tag'] ?? null, "A {$status}." );
		}

		// Another plugin's route, and one of this plugin's own that is not the state route, are left as they are.
		// The other route is registered here, not left to whichever test ran before, and on a network Site Health
		// is the super admin's.
		$this->service( \CreativeBranding\SkateboardBuilder\Health\SiteHealth::class )->register();
		$this->restRoutes();
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin );
		if ( is_multisite() ) {
			grant_super_admin( $admin );
		}
		foreach ( array( '/wp/v2/types', '/cbuild/v1/site-health/catalogue-check' ) as $route ) {
			$request  = new WP_REST_Request( 'GET', $route );
			$response = apply_filters( 'rest_post_dispatch', rest_ensure_response( rest_get_server()->dispatch( $request ) ), rest_get_server(), $request );
			self::assertSame( 200, $response->get_status() );
			self::assertArrayNotHasKey( 'Cache-Control', $response->get_headers(), $route );
		}
	}

	// Spec review of milestone 7, should-fix: the picture's written description had no test in French. Spec, The
	// picture: "a written description of the build"; Internationalisation: no sentence is built by joining words.
	/**
	 * #90: the route's own time and queries, in a Server-Timing header, to a signed-in user who can manage WooCommerce
	 * alone, so the priming work can be measured on a real host (Zach, 22 November: shop managers only, no filter).
	 */
	public function test_a_shop_manager_is_told_the_routes_time_and_queries_and_no_one_else_is(): void {
		$query = array(
			'cbuild' => array( 'step' => 'deck' ),
			'page'   => $this->kit,
		);
		self::assertArrayNotHasKey( 'Server-Timing', $this->ask( $query )->get_headers(), 'a visitor' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'customer' ) ) );
		self::assertArrayNotHasKey( 'Server-Timing', $this->ask( $query )->get_headers(), 'a customer' );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$response = $this->ask( $query );
		$timing   = $response->get_headers()['Server-Timing'] ?? '';
		self::assertMatchesRegularExpression( '#^cbuild-route;dur=\d+\.\d, cbuild-queries;desc="\d+"(, cbuild-[a-z]+;dur=\d+\.\d)*$#', $timing );
		preg_match( '#dur=([\d.]+).*desc="(\d+)"#', $timing, $read );
		self::assertGreaterThan( 0.0, (float) $read[1], 'the route takes some time' );
		self::assertGreaterThan( 0, (int) $read[2], 'and asks the database something' );
		self::assertSame( 'no-store', $response->get_headers()['Cache-Control'] ?? null, 'the other headers as they were' );
		self::assertArrayNotHasKey( 'Server-Timing', $this->ask( array( 'picks' => array( 'deck' => 1 ) ), 999999999 )->get_headers(), 'an error is not timed' );
		wp_set_current_user( 0 );
	}

	/**
	 * #125: the deck step's phases in the same header, the shelf, the cards and the decks' boards (D-365), so a shop
	 * manager sees where the route's time goes; still no one else is sent them.
	 */
	public function test_a_shop_manager_is_told_the_deck_steps_phases_and_no_one_else_is(): void {
		$query = array(
			'cbuild' => array( 'step' => 'deck' ),
			'page'   => $this->kit,
			'width'  => '8in',
		);
		self::assertArrayNotHasKey( 'Server-Timing', $this->ask( $query )->get_headers(), 'a visitor' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'customer' ) ) );
		self::assertArrayNotHasKey( 'Server-Timing', $this->ask( $query )->get_headers(), 'a customer' );

		wp_set_current_user( self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$timing = $this->ask( $query )->get_headers()['Server-Timing'] ?? '';
		self::assertMatchesRegularExpression( '#^cbuild-route;dur=\d+\.\d, cbuild-queries;desc="\d+", cbuild-shelf;dur=\d+\.\d, cbuild-cards;dur=\d+\.\d, cbuild-boards;dur=\d+\.\d$#', $timing );
		preg_match_all( '#cbuild-([a-z]+);dur=([\d.]+)#', $timing, $read );
		$took = array_combine( $read[1], array_map( 'floatval', $read[2] ) );
		// Each phase is this request's alone, inside the route's time: none is carried over from the requests before.
		self::assertLessThanOrEqual( $took['route'] + 0.2, $took['shelf'] + $took['cards'] + $took['boards'], 'the phases are within the route' );
		wp_set_current_user( 0 );
	}
}
