<?php
/**
 * What the placement route keeps: the placement with the visit, and a graphic something holds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\SessionCart;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Port\GraphicsCarted;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\SavedBuildStore;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\SendsPlacements;
use WP_REST_Request;

/**
 * Spec: The editor (A2). The placement is kept with the visit and taken off by Delete; a graphic removed or replaced
 * is deleted unless a saved build, the cart or an order holds it, the session's cart read the same by the cart port
 * and the graphics' reader (D-2150).
 */
final class PlacementKeepingTest extends CartTestCase {

	use SendsPlacements;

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

	// #423 (D-4229): Fill to edges starts from where the editor shows the graphic, sent with the framing, not from the
	// placement kept before it, so a move or a turn still waiting for the shopper's pause is filled from. Turned a
	// quarter, the graphic grows by the deck's length where it was sent, 2 × (409,575 + 2,000) wide (#443, D-4290).
	public function test_fill_to_edges_starts_from_the_placement_the_editor_sends_with_it(): void {
		$this->placed( array( 'at' => '0,0,50800,0' ) );
		$this->placed(
			array(
				'frame' => 'fill',
				'at'    => '100000,2000,50800,90',
			)
		);
		self::assertSame( '100000,2000,823150,90', WC()->session->get( GraphicKeys::PLACED )[ $this->kit ]['at'] );
	}

	// #300 (D-2737): Remove graphic keeps an upload a saved build of the shopper's, a line of the cart or an order
	// holds, and deletes it once none does.
	public function test_remove_keeps_a_graphic_a_saved_build_the_cart_or_an_order_holds(): void {
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+3@example.com' ) );
		wp_set_current_user( $shopper );
		$token = 'abababababababababababababababab';
		$this->graphic( $token, GraphicOwner::signedIn( $shopper )->key, 2550, 9600 );
		$at    = new \DateTimeImmutable( '2026-12-06 12:00:00', new \DateTimeZone( 'UTC' ) );
		$build = new SavedBuild( '0b6a9c3e-0f5d-4c1e-9a2b-3c4d5e6f7a8b', $shopper, $this->kit, array( 'deck' => $this->parts['deck'] ), false, 'Mine', $at, $at, null, new SavedArt( $token, '0,0,50800,0' ) );
		$saved = $this->service( SavedBuildStore::class );
		self::assertTrue( $saved->put( $build ) );
		$this->removed( $token );
		self::assertNotNull( $this->service( GraphicStore::class )->find( $token ), 'a saved build holds it' );
		$saved->delete( $shopper, $build->uuid );
		WC()->cart->add_to_cart( $this->parts['deck'], 1, 0, array(), array( GraphicLineKeys::CART => array( 'token' => $token ) ) );
		$this->removed( $token );
		self::assertNotNull( $this->service( GraphicStore::class )->find( $token ), 'a line of the cart holds it' );
		WC()->cart->empty_cart();
		$ordered = 'acacacacacacacacacacacacacacacac';
		$this->service( GraphicStore::class )->add( new Graphic( $ordered, GraphicOwner::signedIn( $shopper )->key, GraphicType::Png, 2550, 9600, 1000, $at, 7, array( 7 ) ) );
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
		WC()->cart->add_to_cart( $this->parts['deck'], 1, 0, array(), array( GraphicLineKeys::CART => array( 'token' => $second ) ) );
		self::assertSame( 200, $this->place( array( 'frame' => 'fit' ), $third )->get_status() );
		self::assertNotNull( $store->find( $second ), 'a line of the cart holds the one replaced' );
		WC()->cart->empty_cart();
	}

	// #431 (D-4096): after checkout the builder's session still shows the ordered graphic placed. Refused, its order
	// let it go and the shop keeps it its unordered days; "Use another image" deleted it at once, as Remove graphic
	// deletes one no order holds. It stays on the shop's clock.
	public function test_another_image_placed_keeps_the_one_it_replaces_where_an_order_let_it_go(): void {
		$second = 'bebebebebebebebebebebebebebebebe';
		$this->graphic( $second, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
		$store = $this->service( GraphicStore::class );
		self::assertSame( 200, $this->place( array( 'frame' => 'fit' ) )->get_status() );
		$order = wc_create_order();
		$holds = $this->service( \CreativeBranding\SkateboardBuilder\Port\GraphicHolds::class );
		$holds->hold( self::TOKEN, $order->get_id() );
		$holds->release( self::TOKEN, $order->get_id(), new \DateTimeImmutable( '2026-12-29 12:00:00', new \DateTimeZone( 'UTC' ) ) );
		self::assertSame( 200, $this->place( array( 'frame' => 'fit' ), $second )->get_status() );
		self::assertNotNull( $store->find( self::TOKEN ), 'refused, it is kept the shop\'s days' );
		$this->removed( $second );
		self::assertNull( $store->find( $second ), 'one no order held is still deleted' );
	}

	// The lane audit's blocker (D-2740): WooCommerce loads no cart on a REST request (class-woocommerce.php:1033, 734),
	// so the route's Remove must read the shopper's cart from their session: a deleted graphic would stop the carted
	// line at checkout.
	public function test_remove_on_a_request_with_no_cart_keeps_a_graphic_the_sessions_cart_holds(): void {
		$shopper = self::factory()->user->create( array( 'role' => 'customer', 'user_email' => 'shopper+6@example.com' ) );
		wp_set_current_user( $shopper );
		$token = 'adadadadadadadadadadadadadadadad';
		$this->graphic( $token, GraphicOwner::signedIn( $shopper )->key, 2550, 9600 );
		WC()->cart->add_to_cart( $this->parts['deck'], 1, 0, array(), array( GraphicLineKeys::CART => array( 'token' => $token ) ) );
		WC()->cart->calculate_totals();
		self::withoutCart( fn() => $this->removed( $token ) );
		self::assertNotNull( $this->service( GraphicStore::class )->find( $token ), 'the session\'s cart holds it' );
		WC()->cart->empty_cart();
		self::withoutCart( fn() => $this->removed( $token ) );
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
		WC()->cart->add_to_cart( $this->parts['deck'], 1, 0, array(), array( GraphicLineKeys::CART => array( 'token' => $token ) ) );
		WC()->cart->calculate_totals();
		$cart = WC()->cart;
		$keys = array_keys( $cart->get_cart() );
		self::assertCount( 1, $keys );
		self::assertSame( $keys, array_keys( SessionCart::items() ?? array() ), 'the request\'s cart where it has one' );
		[ $items, $held, $holds ] = self::withoutCart(
			function () use ( $token ): array {
				$carted = $this->service( GraphicsCarted::class );
				return array(
					SessionCart::items(),
					$this->service( Cart::class )->held(),
					array( $carted->carts( $token ), $carted->carts( 'afafafafafafafafafafafafafafafaf' ) ),
				);
			}
		);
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

	/**
	 * The work's answer on a request with no cart, as a REST request has none; the cart put back whatever it threw, so
	 * a failure leaves no later test without one (the 1.11.0 audit's ALL-L3-9).
	 *
	 * @template T
	 * @param callable(): T $work The work.
	 * @return T
	 */
	private static function withoutCart( callable $work ): mixed {
		$cart      = WC()->cart;
		WC()->cart = null;
		try {
			return $work();
		} finally {
			WC()->cart = $cart;
		}
	}
}
