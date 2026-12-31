<?php
/**
 * A shop with a kit, and the state route to ask about it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Port\RouteSettings;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;
use CreativeBranding\SkateboardBuilder\Service\RouteTerms;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use WP_REST_Request;
use WP_REST_Response;
use CreativeBranding\SkateboardBuilder\Hooks\CardHooks;
use CreativeBranding\SkateboardBuilder\Rest\PrivateAnswers;

/**
 * The fixture the state route's integration tests share (D-3466): the route and the filter that keeps its answers
 * out of caches registered, a kit of two decks and two trucks indexed in their categories, with a Street preset, and
 * the helpers that ask the route as WordPress serves a request and read its answer against `schema/state.json`.
 *
 * Its name leaves out "TestCase" on purpose: tools/focused.sh skips a `*TestCase.php` file when it looks for the
 * classes that use a changed class, and this one's tests are the route's.
 */
abstract class StateRouteCase extends IntegrationTestCase {

	use StateSchema;

	// The subclasses add parts of their own, so the trait's part() is theirs too (D-3466).
	use StocksDecksAndTrucks {
		part as protected;
	}

	/**
	 * The kit.
	 *
	 * @var int
	 */
	protected int $kit;

	/**
	 * The parts, by a name of the test's own.
	 *
	 * @var array<string, int>
	 */
	protected array $parts = array();

	/**
	 * The deck and trucks slots' categories, by slot key.
	 *
	 * @var array<string, int>
	 */
	protected array $categories = array();

	/**
	 * The locale switcher there before the test, put back after it (the 1.10.0 audit's ALL-P-6, D-3278).
	 */
	protected ?\WP_Locale_Switcher $switcher = null;

	public function set_up(): void {
		$this->switcher = $GLOBALS['wp_locale_switcher'] ?? null;
		parent::set_up();
		// What keeps each slot's kept parts current (D-116).
		$this->service( CardHooks::class )->register();
		$_SERVER['REMOTE_ADDR'] = '203.0.113.7';
		// WordPress's test case puts the hooks back as they were after each test, and the plugin adds its own once.
		rest_get_server();
		$this->service( StateRoute::class )->register();
		// Every route's answers kept out of caches by one filter (D-2287).
		$this->service( PrivateAnswers::class )->register();
		$this->restRoutes();

		[ $decks, $trucks ] = self::deckAndTruckCategories();
		$this->parts         = $this->decksAndTrucks( 'Deck 8.0 & co', $decks, $trucks );

		$this->categories          = array(
			'deck'   => $decks,
			'trucks' => $trucks,
		);
		$slots                     = self::deckAndTruckSlots( $decks, $trucks );
		$slots['slots'][1]['help'] = 'Sold in pairs.';
		$street                    = array_fill_keys( array( 'wheels', 'bearings', 'hardware', 'grip' ), $this->parts['deck 8.0'] );
		$this->kit                 = KitFactory::kit(
			'Complete',
			array(
				Options::META_KIT_SLOTS    => $slots,
				Options::META_KIT_PRESETS  => array(
					'schema_version' => 1,
					'presets'        => array(
						array(
							'name'        => 'Street',
							'description' => 'For ledges.',
							'picks'       => array(
								'deck'   => $this->parts['deck 8.0'],
								'trucks' => $this->parts['truck 139'],
							) + $street,
						),
					),
				),
				Options::META_KIT_ASSEMBLY => array(
					'schema_version' => 1,
					'default_on'     => false,
					'fee'            => '15',
					'lead_time'      => 'Two working days.',
					'returns_notice' => 'An assembled board goes back whole.',
				),
			)
		)->get_id();
	}

	public function tear_down(): void {
		remove_all_filters( 'get_available_languages' );
		$GLOBALS['wp_locale_switcher'] = $this->switcher;
		parent::tear_down();
	}

	/**
	 * A kit like set_up's whose Street is whole (#104), and the kit the route is asked about: each of its picks one of its slot's parts, in stock and
	 * fitting, so its tile is shown. Set up's Street names the 8.0 deck in every other slot, which no other slot
	 * offers, so it is left out for shoppers.
	 *
	 * @param array<string, mixed>|null                                        $layout  The kit's layout document, or null for one saved before 1.0.0.
	 * @param (callable(array<string, int>): list<array<string, mixed>>)|null $presets  The kit's presets from the whole Street's picks, or null for that Street alone.
	 * @param array<string, mixed>|null                                        $settings The kit's settings document, or null for one saved before 1.2.0.
	 * @return array{kit: int, picks: array<string, int>}
	 */
	protected function whole( ?array $layout = null, ?callable $presets = null, ?array $settings = null ): array {
		$slots = KitDocuments::slots();
		$picks = array(
			'deck'   => $this->parts['deck 8.0'],
			'trucks' => $this->parts['truck 139'],
		);
		foreach ( array(
			'wheels'   => array(
				'wheel_diameter' => '52.0000',
				'set_size'       => '4',
			),
			'bearings' => array(
				'bearing_bore' => '8.0000',
				'set_size'     => '8',
			),
			'hardware' => array(
				'bolt_length' => '1.0000',
				'set_size'    => '8',
			),
			'grip'     => array(
				'grip_width'  => '9.0000',
				'grip_length' => '33.0000',
			),
		) as $key => $specs ) {
			$this->categories[ $key ] = self::factory()->term->create( array( 'taxonomy' => 'product_cat' ) );
			$picks[ $key ]            = $this->part( ucfirst( $key ) . ' for Street', '10', $specs, $this->categories[ $key ] );
		}
		foreach ( $slots['slots'] as $at => $slot ) {
			if ( isset( $this->categories[ $slot['key'] ] ) ) {
				$slots['slots'][ $at ]['sources'] = array( 'categories' => array( $this->categories[ $slot['key'] ] ) );
			}
		}
		$slots['slots'][1]['help'] = 'Sold in pairs.';
		$kit                       = KitFactory::kit(
			'Complete, whole',
			array(
				Options::META_KIT_SLOTS    => $slots,
				Options::META_KIT_PRESETS  => array(
					'schema_version' => 1,
					'presets'        => null === $presets ? array(
						array(
							'name'        => 'Street',
							'description' => 'For ledges.',
							'picks'       => $picks,
						),
					) : $presets( $picks ),
				),
				Options::META_KIT_ASSEMBLY => array(
					'schema_version' => 1,
					'default_on'     => false,
					'fee'            => '15',
					'lead_time'      => 'Two working days.',
					'returns_notice' => 'An assembled board goes back whole.',
				),
				Options::META_KIT_LAYOUT   => $layout,
				Options::META_KIT_SETTINGS => $settings,
			)
		)->get_id();
		// The route is asked about it from here on: every caller set it by hand (the 1.13.0 audit's T4-6).
		$this->kit = $kit;
		return array(
			'kit'   => $kit,
			'picks' => $picks,
		);
	}

	/**
	 * A whole kit's picks, at its review.
	 *
	 * @param array{kit: int, picks: array<string, int>} $whole What `whole()` made.
	 * @return array<string, string>
	 */
	protected static function atReview( array $whole ): array {
		return array_map( 'strval', $whole['picks'] ) + array( 'step' => 'review' );
	}

	/**
	 * Ask the route, as WordPress serves a request: its last filter run on the answer.
	 *
	 * @param array<string, mixed>  $query   The query's arguments.
	 * @param array<string, string> $headers The request's headers.
	 */
	protected function ask( array $query = array(), ?int $kit = null, array $headers = array() ): WP_REST_Response {
		$request = new WP_REST_Request( 'GET', '/cbuild/v1/kits/' . ( $kit ?? $this->kit ) . '/state' );
		$request->set_query_params( $query );
		foreach ( $headers as $name => $value ) {
			$request->set_header( $name, $value );
		}
		return self::dispatched( $request );
	}

	/**
	 * An answer's body, as the script reads it: through JSON.
	 *
	 * @return array<string, mixed>
	 */
	protected static function body( WP_REST_Response $response ): array {
		$body = json_decode( (string) wp_json_encode( rest_get_server()->response_to_data( $response, false ) ), true );
		self::assertIsArray( $body );
		return $body;
	}

	/**
	 * A 200 whose body the published schema accepts.
	 *
	 * @param array<string, mixed> $query The query's arguments.
	 * @return array<string, mixed>
	 */
	protected function answer( array $query = array() ): array {
		$response = $this->ask( $query );
		self::assertSame( 200, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
		$body  = self::body( $response );
		$valid = rest_validate_value_from_schema( $body, self::schema(), 'state' );
		self::assertTrue( $valid, is_wp_error( $valid ) ? $valid->get_error_message() : '' );
		return $body;
	}

	/**
	 * Set the limit and the header.
	 */
	protected function terms( int $rate, string $header = '' ): void {
		$settings = $this->service( ShopSettings::class );
		self::assertInstanceOf( RouteSettings::class, $settings );
		$settings->saveRoute(
			array(
				RouteTerms::RATE  => $rate,
				RouteTerms::PROXY => $header,
			)
		);
	}

	/**
	 * fr_CA a language the site has, and a switcher to reach it, as a request that asks for it finds them; tear_down
	 * puts both back. One home for what StateRouteWordsTest wrote by hand (the 1.13.0 audit's T4-7).
	 */
	protected static function frenchListed(): void {
		add_filter( 'get_available_languages', static fn( array $languages ): array => array_merge( $languages, array( 'fr_CA' ) ) );
		$GLOBALS['wp_locale_switcher'] = new \WP_Locale_Switcher();
		$GLOBALS['wp_locale_switcher']->init();
	}

	/**
	 * Let the site switch to Canadian French, and give a spy that notes each locale a string is translated in.
	 *
	 * @param array<string, true> $during The locales noted, by reference.
	 * @return \Closure(string): string The spy, for a gettext filter.
	 */
	protected static function localeSpy( array &$during ): \Closure {
		self::frenchListed();
		return static function ( string $translation ) use ( &$during ): string {
			$during[ determine_locale() ] = true;
			return $translation;
		};
	}

	/**
	 * A review of a product, as a shopper leaves one, and WooCommerce's numbers worked out again from its reviews: the
	 * rating's meta is added after `wp_insert_comment()` counts the post's comments (wp-includes/comment.php:2206,
	 * :2220), so the count is asked for again, as WooCommerce's own review form has it done.
	 */
	protected static function review( int $product, int $rating, int $shopper ): void {
		$comment = wp_insert_comment(
			array(
				'comment_post_ID'      => $product,
				'comment_type'         => 'review',
				'comment_approved'     => 1,
				'comment_author'       => 'Shopper ' . $shopper,
				'comment_author_email' => 'shopper+' . $shopper . '@example.com',
				'comment_content'      => 'Rides well.',
				'comment_meta'         => array( 'rating' => $rating ),
			)
		);
		self::assertIsInt( $comment );
		// The rating's meta is added after the comment is counted, so the count is taken again: core fires
		// wp_update_comment_count on every call (wp-includes/comment.php:2896 on 7.0), and each WooCommerce runs its own
		// updater there. WC_Comments::clear_transients() itself is deprecated in 11.4.0 (M22).
		wp_update_comment_count_now( $product );
	}

	/**
	 * A set of wheels in the whole kit's wheels category, indexed.
	 *
	 * @param string $name     Its name.
	 * @param string $price    Its price, as the shop enters it.
	 * @param string $diameter Its diameter in millimetres.
	 */
	protected function wheels( string $name, string $price, string $diameter = '52.0000' ): int {
		return $this->part(
			$name,
			$price,
			array(
				'wheel_diameter' => $diameter,
				'set_size'       => '4',
			),
			$this->categories['wheels']
		);
	}
}
