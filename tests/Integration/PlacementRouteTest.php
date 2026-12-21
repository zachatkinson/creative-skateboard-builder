<?php
/**
 * The editor's placement route: whose graphic, which kit, the nonce and the limits.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Plugin;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\Tally;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\Sender;
use CreativeBranding\SkateboardBuilder\Service\PlacementRate;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\SendsPlacements;
use WC_Product_Simple;
use WP_REST_Request;

/**
 * Spec: The editor (A2), The server decides. The editor is offered only for the shopper's own graphic, on a deck of a
 * kit the visitor may see that takes one, where the kit's switch is on; a placement needs the nonce and counts against
 * its rate limit; and each answer is kept out of caches (D-2076, D-2150, D-2287).
 */
final class PlacementRouteTest extends CartTestCase {

	use SendsPlacements;

	public function test_another_shoppers_graphic_is_not_there(): void {
		$this->graphic( 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb', GraphicOwner::session( 'ffffffffffffffffffffffffffffffff' )->key, 100, 100 );
		$answer = $this->place( array( 'frame' => 'fit' ), 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb' );
		self::assertSame( 404, $answer->get_status() );
		self::assertSame( 'cbuild_no_graphic', $answer->as_error()->get_error_code() );
		// The 1.11.0 release audit's U-4 (D-3553): the editor shows the message as sent, so it says what to do next.
		self::assertSame( 'This graphic can\'t be found. Upload it again.', $answer->as_error()->get_error_message() );
		self::assertSame( 404, $this->place( array( 'frame' => 'fit' ), 'cccccccccccccccccccccccccccccccc' )->get_status(), 'nor one that never was' );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
	}

	public function test_a_signed_in_shoppers_placement_is_checked_against_their_own_graphic_and_refused_on_anothers(): void {
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+1@example.com' ) );
		$other   = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+2@example.com' ) );
		$this->graphic( 'dddddddddddddddddddddddddddddddd', GraphicOwner::signedIn( $shopper )->key, 2550, 9600 );
		$this->graphic( 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee', GraphicOwner::signedIn( $other )->key, 2550, 9600 );
		wp_set_current_user( $shopper );
		self::assertSame( 200, $this->place( array( 'frame' => 'fit' ), 'dddddddddddddddddddddddddddddddd' )->get_status(), 'their own' );
		$answer = $this->place( array( 'frame' => 'fit' ), 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee' );
		self::assertSame( 404, $answer->get_status(), 'another shopper\'s is not there' );
		self::assertSame( 'cbuild_no_graphic', $answer->as_error()->get_error_code() );
		self::assertSame( 404, $this->place( array( 'frame' => 'fit' ) )->get_status(), 'nor the session\'s, once they are signed in' );
		wp_set_current_user( 0 );
	}

	// The 1.13.0 release audit's SEC-3 (D-3900): a shop manager reads any graphic (D-2104, D-2832), but places only
	// their own, so a customer's upload never reaches staff's cart or order and is never kept from its owner's Delete.
	public function test_a_shop_manager_places_their_own_graphic_and_not_a_customers(): void {
		$customer = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+3@example.com' ) );
		$manager  = self::factory()->user->create( array( 'role' => 'shop_manager', 'user_email' => 'shopper+4@example.com' ) );
		$this->graphic( 'dddddddddddddddddddddddddddddddd', GraphicOwner::signedIn( $manager )->key, 2550, 9600 );
		$this->graphic( 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee', GraphicOwner::signedIn( $customer )->key, 2550, 9600 );
		wp_set_current_user( $manager );
		self::assertTrue( current_user_can( 'manage_woocommerce' ), 'staff' );
		$answer = $this->place( array( 'frame' => 'fit' ), 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee' );
		self::assertSame( 404, $answer->get_status(), 'a customer\'s is not there to place' );
		self::assertSame( 'cbuild_no_graphic', $answer->as_error()->get_error_code() );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ), 'nothing placed' );
		self::assertSame( 200, $this->place( array( 'frame' => 'fit' ), 'dddddddddddddddddddddddddddddddd' )->get_status(), 'their own' );
		wp_set_current_user( 0 );
	}

	public function test_the_editor_is_offered_only_on_a_deck_that_takes_a_graphic_in_a_kit_whose_switch_is_on(): void {
		$this->offer( false );
		self::assertSame( 404, $this->place( array( 'frame' => 'fit' ) )->get_status(), 'the switch off' );
		$this->offer( true );
		$plain = $this->deck( '8.0000' );
		self::assertSame( 404, $this->place( array( 'frame' => 'fit' ), self::TOKEN, $plain )->get_status(), 'a deck that takes none' );
		$this->takes( $plain );
		self::assertSame( 200, $this->place( array( 'frame' => 'fit' ), self::TOKEN, $plain )->get_status() );
		$elsewhere = new WC_Product_Simple();
		$elsewhere->set_name( 'Not this kit\'s' );
		$elsewhere->set_status( 'publish' );
		$elsewhere->set_regular_price( '50' );
		$elsewhere->update_meta_data( Options::META_SPECS, array( 'deck_width' => '8.5000' ) );
		$elsewhere->update_meta_data( GraphicKeys::DECK, 'yes' );
		$elsewhere->save();
		self::assertSame( 404, $this->place( array( 'frame' => 'fit' ), self::TOKEN, $elsewhere->get_id() )->get_status(), 'a deck the kit\'s deck step does not take' );
	}

	// The release audit's SEC-6 (D-2282): a kit a visitor can't see places nothing, its switch on or not.
	public function test_a_kit_a_visitor_cant_see_places_nothing(): void {
		$this->offer( true );
		wp_update_post(
			array(
				'ID'          => $this->kit,
				'post_status' => 'draft',
			)
		);
		self::assertSame( 404, $this->place( array( 'frame' => 'fit' ) )->get_status() );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
	}

	public function test_a_placement_needs_the_nonce(): void {
		$answer = $this->place( array( 'frame' => 'fit' ), self::TOKEN, null, 'stale' );
		self::assertSame( 403, $answer->get_status() );
		self::assertSame( 'cbuild_graphic_nonce', $answer->as_error()->get_error_code() );
		$request = new WP_REST_Request( 'DELETE', '/cbuild/v1/graphics/placement' );
		$request->set_param( 'kit', $this->kit );
		self::assertSame( 403, self::dispatched( $request )->get_status() );
	}

	// Audit #18 (D-2235): placements count against their own limit by address, and the one past it is answered 429 with
	// the rate limit's code and when to try again, and nothing is placed.
	public function test_a_placement_past_its_own_count_is_refused_with_the_rate_limits_code(): void {
		$_SERVER['REMOTE_ADDR'] = '203.0.113.12';
		// The count's clock held at the middle of a minute: the 600 counts before the route is asked take long enough, in
		// a whole run, for the minute to turn and start a fresh count (the flake D-2285 records).
		$container = Plugin::container();
		$was       = $container->get( PlacementRate::class );
		$rate      = new PlacementRate( $this->service( Tally::class ), new FakeClock( 1_800_000_030 ), $this->service( ShopSettings::class ) );
		$container->set( PlacementRate::class, $rate );
		try {
			$who = Sender::who( '' );
			for ( $sent = 1; $sent < PlacementRate::LEAST; ++$sent ) {
				self::assertSame( 0, $rate->wait( $who ) );
			}
			self::assertSame( 200, $this->place( array( 'frame' => 'fit' ) )->get_status(), 'the most itself is taken' );
			WC()->session->set( GraphicKeys::PLACED, null );
			$refused = $this->place( array( 'frame' => 'fit' ) );
			self::assertSame( 429, $refused->get_status() );
			self::assertSame( 'cbuild_rate_limited', $refused->get_data()['code'] ?? null );
			self::assertSame( '30', $refused->get_headers()['Retry-After'] ?? null, 'the rest of the minute' );
			self::assertNull( WC()->session->get( GraphicKeys::PLACED ), 'nothing placed past it' );
			$_SERVER['REMOTE_ADDR'] = '203.0.113.13';
			self::assertSame( 200, $this->place( array( 'frame' => 'fit' ) )->get_status(), 'another address is counted apart' );
		} finally {
			$container->set( PlacementRate::class, $was );
		}
	}

	// The DRY/SOLID audit's COH-B-7 (D-2275): Remove graphic counts against the builder's rate limit by either path, the
	// plain form's and the route's; past it the route answers 429 with when to try again, and the placement stays.
	public function test_a_remove_past_the_builders_rate_limit_is_refused_and_the_placement_kept(): void {
		update_option( Options::SETTINGS, array( 'rate_limit' => BuildTerms::RATE_MIN ) );
		$_SERVER['REMOTE_ADDR'] = '203.0.113.31';
		// The 1.13.0 whole-tests audit's T3-2: the ten counts and the DELETE in one minute, by a clock held there, so
		// a minute that turns between them can't answer 204 (#271, D-2285).
		$this->inOneWindow();
		$this->placed( array( 'frame' => 'fit' ) );
		$request = new WP_REST_Request( 'DELETE', '/cbuild/v1/graphics/placement' );
		$request->set_param( 'kit', $this->kit );
		$request->set_header( 'X-CBuild-Nonce', wp_create_nonce( GraphicAnswers::NONCE ) );
		$limit = $this->service( RateLimit::class );
		for ( $sent = 1; $sent <= BuildTerms::RATE_MIN; ++$sent ) {
			self::assertSame( 0, $limit->wait( ...Sender::of( '' ) ) );
		}
		$refused = self::dispatched( $request );
		self::assertSame( 429, $refused->get_status() );
		self::assertSame( 'cbuild_rate_limited', $refused->get_data()['code'] ?? null );
		self::assertGreaterThan( 0, (int) ( $refused->get_headers()['Retry-After'] ?? 0 ) );
		self::assertNotSame( array(), WC()->session->get( GraphicKeys::PLACED ), 'the placement stays' );
	}

	public function test_each_answer_is_kept_out_of_caches_and_search(): void {
		$answer = $this->place( array( 'frame' => 'fit' ) );
		self::assertSame( 'private, no-store', $answer->get_headers()['Cache-Control'] ?? null );
		self::assertSame( 'noindex', $answer->get_headers()['X-Robots-Tag'] ?? null );
	}
}
