<?php
/**
 * The editor's placement route, on WordPress and WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Port\ShopSettings;
use CreativeBranding\SkateboardBuilder\Port\Tally;
use CreativeBranding\SkateboardBuilder\Plugin;
use CreativeBranding\SkateboardBuilder\Service\RateLimit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Rest\PlacementRoute;
use CreativeBranding\SkateboardBuilder\Rest\Sender;
use CreativeBranding\SkateboardBuilder\Service\PlacementRate;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use WC_Product_Simple;
use WP_REST_Request;
use WP_REST_Response;

/**
 * Spec: The editor (A2), The server decides. The placement the browser sends, its offset, scale and turn as numbers,
 * is checked again by the server, which works out the resolution and the safe area itself; Fit to deck, Fill to edges
 * and Reset are the server's; the placement is kept with the visit; and the editor is offered only for the shopper's
 * own graphic, on a deck of the kit that takes one, where the kit's switch is on (D-2076, D-2150).
 */
final class PlacementRouteTest extends CartTestCase {

	use PlacesGraphics;

	/** The visitor's session token. */
	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** Their graphic: an 8.5 by 32 in deck's art at 300 DPI, 2,550 by 9,600 pixels. */
	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	public function set_up(): void {
		parent::set_up();
		$this->service( PlacementRoute::class )->register();
		// Every route's answers kept out of caches by one filter (D-2287).
		$this->service( \CreativeBranding\SkateboardBuilder\Rest\PrivateAnswers::class )->register();
		$this->restRoutes();
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		wp_set_current_user( 0 );
		WC()->session->set( GraphicKeys::SESSION, self::VISITOR );
		WC()->session->set( GraphicKeys::PLACED, null );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
		$this->graphic( self::TOKEN, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
	}

	public function tear_down(): void {
		unset( $_SERVER['REMOTE_ADDR'] );
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
		parent::tear_down();
	}

	// From 1.11.0 the bands are 200 and the shop's floor, 100 unless it sets another (#323, D-3171, D-3182).
	public function test_the_server_works_out_the_resolution_of_the_placement_sent(): void {
		// The deck is 8.5 in wide: 2,550 pixels across 8.5 in is 300 DPI, and across 12.75 in, 200.
		$view = $this->placed( array( 'at' => '0,0,215900,0' ) );
		self::assertSame( '0,0,215900,0', $view['at'] );
		self::assertSame( 300, $view['dpi'] );
		self::assertSame( 'sharp', $view['band'] );
		self::assertTrue( $view['orderable'] );
		self::assertSame( 'It will print sharp: 300 DPI at print size.', $view['resolution'] );
		self::assertSame( 'sharp', $this->placed( array( 'at' => '0,0,323850,0' ) )['band'], '200 DPI' );
		$soft = $this->placed( array( 'at' => '0,0,323851,0' ) );
		self::assertSame( 199, $soft['dpi'] );
		self::assertSame( 'soft', $soft['band'] );
		self::assertTrue( $soft['orderable'], 'once the shopper confirms it' );
		self::assertSame( 'It may print a little soft: 199 DPI at print size. Smaller or Fit to deck makes it sharper, or you can order it as it is.', $soft['resolution'] );
		self::assertSame( 'soft', $this->placed( array( 'at' => '0,0,647700,0' ) )['band'], '100 DPI' );
		$low = $this->placed( array( 'at' => '0,0,647701,0' ) );
		self::assertSame( 99, $low['dpi'] );
		self::assertSame( 'low', $low['band'] );
		self::assertFalse( $low['orderable'], 'under 100 can\'t be ordered' );
		self::assertSame( 'It is too low in resolution to print: 99 DPI at print size. Make it smaller with Smaller or Fit to deck.', $low['resolution'] );
	}

	public function test_the_shops_floor_moves_where_a_placement_is_too_low_to_order(): void {
		update_option( Options::SETTINGS, array( 'graphic_least_dpi' => 150 ) );
		// 2,550 pixels across 17 in is 150 DPI.
		self::assertSame( array( 150, 'soft', true ), self::band( $this->placed( array( 'at' => '0,0,431800,0' ) ) ) );
		self::assertSame( array( 149, 'low', false ), self::band( $this->placed( array( 'at' => '0,0,431801,0' ) ) ) );
		update_option( Options::SETTINGS, array( 'graphic_least_dpi' => 200 ) );
		self::assertSame( array( 199, 'low', false ), self::band( $this->placed( array( 'at' => '0,0,323851,0' ) ) ), 'a floor at the sharp line leaves no soft band' );
		update_option( Options::SETTINGS, array( 'graphic_least_dpi' => 30 ) );
		self::assertSame( array( 99, 'low', false ), self::band( $this->placed( array( 'at' => '0,0,647701,0' ) ) ), 'a floor stored out of its range reads as 100' );
		delete_option( Options::SETTINGS );
	}

	/**
	 * A placement's resolution, band and whether it may be ordered.
	 *
	 * @param array<string, mixed> $view The route's answer.
	 * @return array{mixed, mixed, mixed}
	 */
	private static function band( array $view ): array {
		return array( $view['dpi'], $view['band'], $view['orderable'] );
	}

	public function test_a_forged_placement_is_kept_on_the_deck_and_a_sent_resolution_is_never_read(): void {
		$view = $this->placed(
			array(
				'at'        => '9999999,-9999999,1,725',
				'dpi'       => 600,
				'band'      => 'sharp',
				'orderable' => true,
			)
		);
		// Its middle on the bleed, 1/8 in past an 8.5 by 32 in deck; 1/4 in wide at least; one turn at most.
		self::assertSame( '111125,-409575,6350,5', $view['at'] );
		self::assertSame( 10200, $view['dpi'], 'the server\'s own: 2,550 pixels over 1/4 in' );
		$refused = $this->place( array( 'at' => '1,2,3' ) );
		self::assertSame( 400, $refused->get_status(), 'what is no placement is refused by the schema' );
		self::assertSame( 'rest_invalid_param', $refused->as_error()->get_error_code() );
	}

	public function test_fit_to_deck_fill_to_edges_and_reset_are_the_servers(): void {
		$fit = $this->placed( array( 'frame' => 'fit' ) );
		// 9,600 pixels high at 8.5 in wide is 32 in: the art fits the deck exactly.
		self::assertSame( '0,0,215900,0', $fit['at'] );
		$fill = $this->placed( array( 'frame' => 'fill' ) );
		self::assertSame( '0,0,222250,0', $fill['at'], 'the bleed covered: 8.75 in across' );
		$this->placed( array( 'at' => '1000,2000,50800,90' ) );
		self::assertSame( '0,0,57348,90', $this->placed( array( 'frame' => 'fit' ) )['at'], 'Fit keeps the turn' );
		self::assertSame( '0,0,215900,0', $this->placed( array( 'frame' => 'reset' ) )['at'], 'Reset unturns it' );
		self::assertSame( '0,0,215900,0', $this->placed( array() )['at'], 'nothing sent is Fit to deck' );
	}

	public function test_art_past_the_safe_area_is_named_in_words_by_its_edges(): void {
		$view = $this->placed( array( 'frame' => 'fit' ) );
		self::assertSame( array( 'nose', 'tail', 'left', 'right' ), $view['edges'] );
		// The pre-audit walkthrough's defect 9 (D-3298): at Fit to deck each edge is left bare, which is said alone, not
		// that the same edges may be cut off.
		self::assertSame( '', $view['safe'] );
		self::assertSame( 'Your graphic leaves the nose, the tail, the left rail and the right rail blank. Fill to edges covers the whole deck.', $view['bare'] );
		$filled = $this->placed( array( 'frame' => 'fill' ) );
		self::assertSame( 'Part of your graphic is outside the safe area at the nose, the tail, the left rail and the right rail. It may be cut off there.', $filled['safe'] );
		self::assertSame( '', $filled['bare'] );
		$small = $this->placed( array( 'at' => '0,-300000,25400,0' ) );
		self::assertSame( array(), $small['edges'] );
		self::assertSame( '', $small['safe'] );
		self::assertSame( array( 'left' ), $this->placed( array( 'at' => '-100000,0,25400,0' ) )['edges'] );
	}

	// D-2511: the guides draw the shop's bleed, as the print file is made with it: 1/4 in here, past the cut line.
	public function test_the_guides_draw_the_shops_bleed(): void {
		update_option( 'cbuild_settings', array( 'graphic_print_bleed' => '0.25' ) + (array) get_option( 'cbuild_settings', array() ) );
		$guides = $this->placed( array( 'at' => '0,0,215900,0' ) )['guides'];
		self::assertSame( array( 228600, 825500 ), array( $guides['bleed']['width'], $guides['bleed']['height'] ), '8.5 by 32 in, and 1/4 in past each edge' );
		self::assertSame( 215900, $guides['cut']['width'], 'the cut line as it was' );
	}

	public function test_the_view_draws_the_guides_from_the_decks_own_sizes(): void {
		$view   = $this->placed( array( 'at' => '0,0,215900,0' ) );
		$guides = $view['guides'];
		self::assertSame(
			array(
				'x'      => -107950,
				'y'      => -406400,
				'width'  => 215900,
				'height' => 812800,
				'rx'     => 107950,
			),
			$guides['cut']
		);
		self::assertSame( 222250, $guides['bleed']['width'] );
		self::assertSame( 203200, $guides['safe']['width'] );
		self::assertCount( 8, $guides['holes'], 'two trucks of four holes' );
		self::assertSame( '-123825 -422275 247650 844550', $view['box'] );
		self::assertSame( 'translate(0 0) rotate(0)', $view['image']['transform'] );
		// The same numbers the editor's script draws a move with (tests/js/graphic-place.test.ts), in shares of the frame.
		self::assertSame( '--cbuild-layer-x:6.4103%;--cbuild-layer-y:1.8797%;--cbuild-layer-width:87.1795%;--cbuild-layer-height:96.2406%;rotate:0deg', $view['styles']['outside'] );
		self::assertSame( '--cbuild-layer-x:1.4286%;--cbuild-layer-y:0.3876%;--cbuild-layer-width:97.1429%;--cbuild-layer-height:99.2248%;rotate:0deg', $view['styles']['art'] );
		self::assertSame( 'aspect-ratio:247650/844550;inline-size:calc(var(--cbuild-graphic-room,70vh)*247650/844550)', $view['styles']['frame'] );
		self::assertStringEndsWith( ';border-radius:50%/13.2812%', $view['styles']['cut'], 'the ends rounded by half the width' );
		self::assertCount( 8, $view['styles']['holes'] );
		// The display copy's address (PERF-3, D-2297), with the nonce for reading this graphic alone and no REST nonce
		// (the release audit's SEC-10, D-2876).
		self::assertSame( rest_url( 'cbuild/v1/graphics/' . self::TOKEN ) . '&size=view', rawurldecode( (string) remove_query_arg( \CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce::PARAM, $view['src'] ) ) );
		parse_str( (string) wp_parse_url( $view['src'], PHP_URL_QUERY ), $query );
		self::assertArrayNotHasKey( '_wpnonce', $query );
		self::assertNotFalse( wp_verify_nonce( (string) ( $query[ \CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce::PARAM ] ?? '' ), \CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce::action( self::TOKEN ) ), 'an image sends no header, so a signed-in shopper is known by the nonce for this graphic in its address' );
	}

	public function test_the_placement_is_kept_with_the_visit_and_taken_off_by_delete(): void {
		$this->placed( array( 'at' => '1,2,50800,3' ) );
		self::assertSame(
			array(
				$this->kit => array(
					'token' => self::TOKEN,
					'at'    => '1,2,50800,3',
				),
			),
			WC()->session->get( GraphicKeys::PLACED )
		);
		$request = new WP_REST_Request( 'DELETE', '/cbuild/v1/graphics/placement' );
		$request->set_param( 'kit', $this->kit );
		$request->set_header( 'X-CBuild-Nonce', wp_create_nonce( GraphicAnswers::NONCE ) );
		self::assertSame( 204, self::dispatched( $request )->get_status() );
		self::assertSame( array(), WC()->session->get( GraphicKeys::PLACED ) );
		// #300 (D-2737): no saved build, cart line or order holds it, so Remove graphic deletes it.
		self::assertNull( $this->service( GraphicStore::class )->find( self::TOKEN ), 'the graphic deleted' );
	}

	// #300 (D-2737): Remove graphic keeps an upload a saved build of the shopper's, a line of the cart or an order
	// holds, and deletes it once none does.
	public function test_remove_keeps_a_graphic_a_saved_build_the_cart_or_an_order_holds(): void {
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+3@example.com' ) );
		wp_set_current_user( $shopper );
		$token = 'abababababababababababababababab';
		$this->graphic( $token, GraphicOwner::signedIn( $shopper )->key, 2550, 9600 );
		$at    = new \DateTimeImmutable( '2026-12-06 12:00:00', new \DateTimeZone( 'UTC' ) );
		$build = new \CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild( '0b6a9c3e-0f5d-4c1e-9a2b-3c4d5e6f7a8b', $shopper, $this->kit, array( 'deck' => $this->parts['deck'] ), false, 'Mine', $at, $at, null, new \CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt( $token, '0,0,50800,0' ) );
		$saved = $this->service( \CreativeBranding\SkateboardBuilder\Port\SavedBuildStore::class );
		self::assertTrue( $saved->put( $build ) );
		$this->removed( $token );
		self::assertNotNull( $this->service( GraphicStore::class )->find( $token ), 'a saved build holds it' );
		$saved->delete( $shopper, $build->uuid );
		WC()->cart->add_to_cart( $this->parts['deck'], 1, 0, array(), array( \CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys::CART => array( 'token' => $token ) ) );
		$this->removed( $token );
		self::assertNotNull( $this->service( GraphicStore::class )->find( $token ), 'a line of the cart holds it' );
		WC()->cart->empty_cart();
		$ordered = 'acacacacacacacacacacacacacacacac';
		$this->service( GraphicStore::class )->add( new \CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic( $ordered, GraphicOwner::signedIn( $shopper )->key, \CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType::Png, 2550, 9600, 1000, $at, 7, array( 7 ) ) );
		$this->removed( $ordered );
		self::assertNotNull( $this->service( GraphicStore::class )->find( $ordered ), 'an order holds it' );
		$this->removed( $token );
		self::assertNull( $this->service( GraphicStore::class )->find( $token ), 'deleted once none holds it' );
		wp_set_current_user( 0 );
	}

	// The release audit's SEC-7 (D-2833): "Use another image" places a second graphic where the first was, and the
	// first is deleted as Remove graphic deletes one; one a line of the cart holds stays.
	public function test_another_image_placed_deletes_the_one_it_replaces_unless_the_cart_holds_it(): void {
		$second = 'bcbcbcbcbcbcbcbcbcbcbcbcbcbcbcbc';
		$third  = 'bdbdbdbdbdbdbdbdbdbdbdbdbdbdbdbd';
		$this->graphic( $second, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
		$this->graphic( $third, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
		$store = $this->service( GraphicStore::class );
		self::assertSame( 200, $this->place( array( 'frame' => 'fit' ) )->get_status() );
		self::assertSame( 200, $this->place( array( 'frame' => 'fill' ) )->get_status() );
		self::assertNotNull( $store->find( self::TOKEN ), 'the same graphic placed again stays' );
		self::assertSame( 200, $this->place( array( 'frame' => 'fit' ), $second )->get_status() );
		self::assertNull( $store->find( self::TOKEN ), 'the one replaced is deleted' );
		self::assertNotNull( $store->find( $second ), 'the one placed stays' );
		WC()->cart->add_to_cart( $this->parts['deck'], 1, 0, array(), array( \CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys::CART => array( 'token' => $second ) ) );
		self::assertSame( 200, $this->place( array( 'frame' => 'fit' ), $third )->get_status() );
		self::assertNotNull( $store->find( $second ), 'a line of the cart holds the one replaced' );
		WC()->cart->empty_cart();
	}

	// The lane audit's blocker (D-2740): WooCommerce loads no cart on a REST request (class-woocommerce.php:1033, 734),
	// so the route's Remove must read the shopper's cart from their session: a deleted graphic would stop the carted
	// line at checkout.
	public function test_remove_on_a_request_with_no_cart_keeps_a_graphic_the_sessions_cart_holds(): void {
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+6@example.com' ) );
		wp_set_current_user( $shopper );
		$token = 'adadadadadadadadadadadadadadadad';
		$this->graphic( $token, GraphicOwner::signedIn( $shopper )->key, 2550, 9600 );
		WC()->cart->add_to_cart( $this->parts['deck'], 1, 0, array(), array( \CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys::CART => array( 'token' => $token ) ) );
		WC()->cart->calculate_totals();
		$cart      = WC()->cart;
		WC()->cart = null;
		$this->removed( $token );
		WC()->cart = $cart;
		self::assertNotNull( $this->service( GraphicStore::class )->find( $token ), 'the session\'s cart holds it' );
		WC()->cart->empty_cart();
		WC()->cart = null;
		$this->removed( $token );
		WC()->cart = $cart;
		self::assertNull( $this->service( GraphicStore::class )->find( $token ), 'once the session\'s cart lets it go, deleted' );
		wp_set_current_user( 0 );
	}

	// The release audit's ALL-E3 (D-2975): the Cart port's held() and the graphics' reader each wrote "the request's
	// cart, else the session's". Both read through SessionCart now, and give the same lines of a cart only the session
	// holds.
	public function test_the_cart_port_and_the_graphics_reader_read_the_one_session_only_cart(): void {
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+7@example.com' ) );
		wp_set_current_user( $shopper );
		$token = 'aeaeaeaeaeaeaeaeaeaeaeaeaeaeaeae';
		WC()->cart->add_to_cart( $this->parts['deck'], 1, 0, array(), array( \CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys::CART => array( 'token' => $token ) ) );
		WC()->cart->calculate_totals();
		$cart = WC()->cart;
		$keys = array_keys( $cart->get_cart() );
		self::assertCount( 1, $keys );
		self::assertSame( $keys, array_keys( \CreativeBranding\SkateboardBuilder\Adapter\SessionCart::items() ?? array() ), 'the request\'s cart where it has one' );
		WC()->cart = null;
		$items     = \CreativeBranding\SkateboardBuilder\Adapter\SessionCart::items();
		$held      = $this->service( \CreativeBranding\SkateboardBuilder\Port\Cart::class )->held();
		$carted    = $this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicsCarted::class );
		$holds     = array( $carted->carts( $token ), $carted->carts( 'afafafafafafafafafafafafafafafaf' ) );
		WC()->cart = $cart;
		self::assertSame( $keys, array_keys( $items ?? array() ), 'else the session\'s' );
		self::assertSame( $keys, array_keys( $held ), 'the Cart port reads the same lines' );
		self::assertSame( array( true, false ), $holds, 'and the graphics\' reader the same line\'s graphic, and no other' );
		WC()->cart->empty_cart();
		wp_set_current_user( 0 );
	}

	/**
	 * Place a graphic on the kit's deck, then take it off with Remove graphic.
	 *
	 * @param string $token The graphic's token.
	 */
	private function removed( string $token ): void {
		self::assertSame( 200, $this->place( array( 'frame' => 'fit' ), $token )->get_status() );
		$request = new WP_REST_Request( 'DELETE', '/cbuild/v1/graphics/placement' );
		$request->set_param( 'kit', $this->kit );
		$request->set_header( 'X-CBuild-Nonce', wp_create_nonce( GraphicAnswers::NONCE ) );
		self::assertSame( 204, self::dispatched( $request )->get_status() );
	}

	public function test_another_shoppers_graphic_is_not_there(): void {
		$this->graphic( 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb', GraphicOwner::session( 'ffffffffffffffffffffffffffffffff' )->key, 100, 100 );
		$answer = $this->place( array( 'frame' => 'fit' ), 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb' );
		self::assertSame( 404, $answer->get_status() );
		self::assertSame( 'cbuild_no_graphic', $answer->as_error()->get_error_code() );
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

	/**
	 * The editor's view of a placement sent.
	 *
	 * @param array<string, mixed> $sent The parameters.
	 * @return array<string, mixed>
	 */
	private function placed( array $sent ): array {
		$answer = $this->place( $sent );
		self::assertSame( 200, $answer->get_status(), (string) wp_json_encode( $answer->get_data() ) );
		$view = $answer->get_data();
		self::assertIsArray( $view );
		return $view;
	}

	/**
	 * Send a placement.
	 *
	 * @param array<string, mixed> $sent  The parameters.
	 * @param string               $token The graphic's token.
	 * @param int|null             $deck  The deck, the kit's by default.
	 * @param string|null          $nonce The nonce, a fresh one by default.
	 */
	private function place( array $sent, string $token = self::TOKEN, ?int $deck = null, ?string $nonce = null ): WP_REST_Response {
		$request = new WP_REST_Request( 'PUT', '/cbuild/v1/graphics/' . $token . '/placement' );
		$request->set_param( 'kit', $this->kit );
		$request->set_param( 'deck', $deck ?? $this->parts['deck'] );
		foreach ( $sent as $name => $value ) {
			$request->set_param( $name, $value );
		}
		$request->set_header( 'X-CBuild-Nonce', $nonce ?? wp_create_nonce( GraphicAnswers::NONCE ) );
		return self::dispatched( $request );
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
