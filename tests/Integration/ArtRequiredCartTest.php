<?php
/**
 * A deck that takes the shopper's graphic goes to the cart only with it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Cart\ArtRequiredHooks;
use CreativeBranding\SkateboardBuilder\Cart\DeckAloneHooks;
use CreativeBranding\SkateboardBuilder\Cart\DeckAloneLines;
use CreativeBranding\SkateboardBuilder\Cart\GraphicCartHooks;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use WC_Form_Handler;
use WC_Product_Attribute;
use WC_Product_Variable;
use WC_Product_Variation;
use WP_REST_Request;
use WP_REST_Response;

/**
 * #373, Zach's calls of 20 Dec (D-3808): a deck that takes the shopper's graphic, in a kit that offers one, is sold
 * only with the shopper's artwork. The server refuses a complete on it with none placed, and the deck added on its
 * own, on the plain form's post and the Store API's add, never the browser alone; the review names Add your artwork
 * as the missing piece, linked to the deck step, and holds Add to cart. A plain blank, and a kit with the switch off,
 * go to the cart as before.
 *
 * #374 (D-3810): the deck goes to the cart alone only with its artwork placed, the proof checked and the rights
 * confirmed, judged by the complete's own rule (`GraphicCheckout::refusal()`), on both routes. Its line is one deck,
 * carrying the graphic as a complete's deck line does; a complete added later with the same graphic takes it over.
 */
final class ArtRequiredCartTest extends CartTestCase {

	use PlacesGraphics;

	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** An 8.5 by 32 in deck's art at 300 DPI. */
	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	/** The refusal of a graphic placed whose proof or rights are not ticked. */
	private const UNTICKED = 'Tick the box to say you have checked how your graphic prints and that you may print it.';

	public function set_up(): void {
		parent::set_up();
		$this->service( GraphicCartHooks::class )->register();
		$this->service( ArtRequiredHooks::class )->register();
		$this->service( DeckAloneHooks::class )->register();
		$this->visitorOnTheKit( self::VISITOR );
		$this->graphic( self::TOKEN, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
	}

	public function tear_down(): void {
		self::forgetVisitor();
		unset( $_REQUEST['add-to-cart'], $_REQUEST['quantity'], $_SERVER['HTTP_SEC_FETCH_SITE'] );
		$_POST = array();
		parent::tear_down();
	}

	public function test_a_complete_on_a_deck_that_takes_a_graphic_is_refused_with_none_placed_on_either_route(): void {
		$said  = 'This deck is printed with your artwork. Add your artwork on the deck step, then add the complete to the cart.';
		$store = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $this->picks() ),
			)
		);
		self::assertSame( 400, $store->get_status(), (string) wp_json_encode( $store->get_data() ) );
		self::assertSame( $said, $store->get_data()['message'] ?? null );
		self::assertSame( array(), WC()->cart->get_cart(), 'nothing goes to the cart' );
		$this->form( array( 'picks' => $this->picks() ) );
		self::assertSame( array(), self::builds() );
		self::assertContains( $said, self::errors() );
	}

	public function test_a_complete_with_its_graphic_placed_a_plain_blank_and_a_kit_that_offers_none_are_added(): void {
		$this->placed();
		$placed = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array(
					'picks'  => $this->picks(),
					'proof'  => true,
					'rights' => true,
				),
			)
		);
		self::assertSame( 201, $placed->get_status(), (string) wp_json_encode( $placed->get_data() ) );
		WC()->cart->empty_cart();
		WC()->session->set( GraphicKeys::PLACED, null );
		$picks         = $this->picks();
		$picks['deck'] = $this->deck( '8.5000' );
		$plain         = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $picks ),
			)
		);
		self::assertSame( 201, $plain->get_status(), 'a plain blank: ' . wp_json_encode( $plain->get_data() ) );
		WC()->cart->empty_cart();
		$this->offer( false );
		$off = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $this->picks() ),
			)
		);
		self::assertSame( 201, $off->get_status(), 'the switch off: ' . wp_json_encode( $off->get_data() ) );
	}

	public function test_the_deck_added_on_its_own_is_refused_on_either_route_and_a_plain_blank_is_not(): void {
		$said  = 'This deck is sold only with your artwork. Use Add artwork to this board on its page.';
		$store = $this->store( array( 'id' => $this->parts['deck'] ) );
		self::assertSame( 400, $store->get_status(), (string) wp_json_encode( $store->get_data() ) );
		self::assertSame( $said, $store->get_data()['message'] ?? null );
		$_REQUEST['add-to-cart'] = (string) $this->parts['deck'];
		$_REQUEST['quantity']    = '1';
		WC_Form_Handler::add_to_cart_action();
		self::assertSame( array(), WC()->cart->get_cart(), 'nothing goes to the cart' );
		self::assertContains( $said, self::errors() );
		wc_clear_notices();
		$plain = $this->store( array( 'id' => $this->deck( '8.5000' ) ) );
		self::assertSame( 201, $plain->get_status(), 'a plain blank: ' . wp_json_encode( $plain->get_data() ) );
		// A part's line WooCommerce's Order again puts back is judged with its kit's.
		self::assertTrue( apply_filters( 'woocommerce_add_to_cart_validation', true, $this->parts['deck'], 1, 0, array(), array( Options::CART_SLOT => 'deck' ) ) );
	}

	public function test_the_review_names_add_your_artwork_linked_to_the_deck_step_and_holds_add_to_cart(): void {
		$view = $this->review();
		self::assertTrue( $view['errors']['shown'] );
		self::assertSame( 'Add your artwork', end( $view['errors']['items'] )['text'] );
		self::assertStringContainsString( 'cbuild[step]=deck', rawurldecode( end( $view['errors']['items'] )['url'] ), 'it links to the deck step' );
		self::assertFalse( $view['proof']['shown'], 'no proof without a graphic' );
		self::assertFalse( $view['review']['addable'] );
		self::assertTrue( $view['review']['ready'], 'Save build is not held' );
		self::assertTrue( $view['bar']['next']['disabled'] );
		$this->placed();
		$placed = $this->review();
		self::assertFalse( $placed['errors']['shown'], 'with the graphic placed nothing is missing' );
		self::assertTrue( $placed['review']['addable'] );
		$this->offer( false );
		WC()->session->set( GraphicKeys::PLACED, null );
		self::assertTrue( $this->review()['review']['addable'], 'a kit that offers none' );
	}

	public function test_the_deck_alone_goes_to_the_cart_by_the_store_api_with_its_graphic_as_one_deck(): void {
		$this->placed();
		$added = $this->store(
			array(
				'id'       => $this->parts['deck'],
				'quantity' => 3,
				'cbuild'   => array(
					'alone'  => $this->kit,
					'proof'  => true,
					'rights' => true,
				),
			)
		);
		self::assertSame( 201, $added->get_status(), (string) wp_json_encode( $added->get_data() ) );
		$lines = array_values( WC()->cart->get_cart() );
		self::assertCount( 1, $lines, 'the deck alone, no kit line' );
		self::assertSame( $this->parts['deck'], $lines[0]['product_id'] );
		self::assertSame( 1, $lines[0]['quantity'], 'one printed deck' );
		self::assertArrayNotHasKey( Options::CART_SLOT, $lines[0], 'no build' );
		$line = GraphicLine::read( $lines[0][ GraphicLineKeys::CART ] ?? null );
		self::assertNotNull( $line, 'the graphic goes with the deck' );
		self::assertSame( self::TOKEN, $line->token );
		self::assertSame( $this->parts['deck'], $line->deck );
		self::assertSame( $this->kit, $line->kit );
		// The same artwork added alone again is still one printed deck, by either route, each add a request of its own.
		$this->nextRequest();
		$again = $this->store(
			array(
				'id'     => $this->parts['deck'],
				'cbuild' => array(
					'alone'  => $this->kit,
					'proof'  => true,
					'rights' => true,
				),
			)
		);
		self::assertSame( 201, $again->get_status(), (string) wp_json_encode( $again->get_data() ) );
		self::assertSame( array( 1 ), array_values( array_column( WC()->cart->get_cart(), 'quantity' ) ), 'one deck, not two' );
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
		$this->nextRequest();
		$this->deckForm( array( 'proof' => '1', 'rights' => '1' ) );
		self::assertSame( array( 1 ), array_values( array_column( WC()->cart->get_cart(), 'quantity' ) ), 'one deck, not two, by the form' );
	}

	public function test_the_deck_alone_by_the_plain_form_counts_its_ticks_only_from_the_shops_own_pages(): void {
		$this->placed();
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'cross-site';
		$this->deckForm( array( 'proof' => '1', 'rights' => '1' ) );
		self::assertSame( array(), WC()->cart->get_cart(), 'a form another site posts: no ticks' );
		// The 1.13.0 audit's TST-7: refused for its ticks, in their words, not for another reason.
		self::assertContains( self::UNTICKED, self::errors() );
		wc_clear_notices();
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
		$this->deckForm( array( 'proof' => '1', 'rights' => '1' ), '2' );
		$lines = array_values( WC()->cart->get_cart() );
		self::assertCount( 1, $lines, (string) wp_json_encode( self::errors() ) );
		self::assertSame( 1, $lines[0]['quantity'], 'one printed deck' );
		self::assertSame( self::TOKEN, GraphicLine::read( $lines[0][ GraphicLineKeys::CART ] ?? null )?->token );
	}

	public function test_the_deck_alone_is_refused_without_its_graphic_or_its_ticks_and_goes_plain_for_a_kit_that_offers_none(): void {
		$unticked = $this->store(
			array(
				'id'     => $this->parts['deck'],
				'cbuild' => array( 'alone' => $this->kit ),
			)
		);
		self::assertSame( 400, $unticked->get_status(), 'nothing placed: ' . wp_json_encode( $unticked->get_data() ) );
		self::assertSame( 'This deck is sold only with your artwork. Use Add artwork to this board on its page.', $unticked->get_data()['message'] ?? null );
		$this->placed();
		$placed = $this->store(
			array(
				'id'     => $this->parts['deck'],
				'cbuild' => array(
					'alone'  => $this->kit,
					'rights' => true,
				),
			)
		);
		// From 1.16.0 the one box, `proof`, answers for the rights; the rights alone are not the box (#442, D-4270).
		self::assertSame( 400, $placed->get_status(), 'no box: ' . wp_json_encode( $placed->get_data() ) );
		// The 1.13.0 audit's TST-7: refused for the missing tick, by its code and words, not its resolution or artwork.
		self::assertSame( 'cbuild_graphic_unconfirmed', $placed->get_data()['code'] ?? null );
		self::assertSame( self::UNTICKED, $placed->get_data()['message'] ?? null );
		self::assertSame( array(), WC()->cart->get_cart() );
		// A kit that offers no graphic sells the deck as a plain blank, carrying none.
		$this->offer( false );
		$plain = $this->store(
			array(
				'id'     => $this->parts['deck'],
				'cbuild' => array(
					'alone'  => $this->kit,
					'proof'  => true,
					'rights' => true,
				),
			)
		);
		self::assertSame( 201, $plain->get_status(), 'the switch off: ' . wp_json_encode( $plain->get_data() ) );
		self::assertArrayNotHasKey( GraphicLineKeys::CART, array_values( WC()->cart->get_cart() )[0] );
	}

	// The 1.13.0 audit's T1-2: the kit a deck alone names is the browser's, so a kit that doesn't offer the deck, the
	// deck's own ID, nothing and an ID that is no post each get the bare refusal, with the graphic placed and ticked
	// for the shop's kit.
	public function test_the_deck_alone_naming_no_kit_of_its_own_gets_the_bare_refusal(): void {
		$this->placed();
		$foreign = \CreativeBranding\SkateboardBuilder\Tests\Support\KitFactory::taking( array( 'deck' => array( $this->parts['trucks'] ) ) );
		$named   = array(
			'a kit that does not offer the deck' => $foreign,
			'the deck itself'                    => $this->parts['deck'],
			'none'                               => 0,
			'no post'                            => 999999,
		);
		foreach ( $named as $case => $kit ) {
			$refused = $this->store(
				array(
					'id'     => $this->parts['deck'],
					'cbuild' => array(
						'alone'  => $kit,
						'proof'  => true,
						'rights' => true,
					),
				)
			);
			self::assertSame( 400, $refused->get_status(), $case . ': ' . wp_json_encode( $refused->get_data() ) );
			self::assertSame( 'This deck is sold only with your artwork. Use Add artwork to this board on its page.', $refused->get_data()['message'] ?? null, $case );
			self::assertSame( array(), WC()->cart->get_cart(), $case );
		}
	}

	public function test_a_complete_with_the_same_graphic_takes_the_deck_alone_line_over(): void {
		$this->placed();
		$alone = $this->store(
			array(
				'id'     => $this->parts['deck'],
				'cbuild' => array(
					'alone'  => $this->kit,
					'proof'  => true,
					'rights' => true,
				),
			)
		);
		self::assertSame( 201, $alone->get_status(), (string) wp_json_encode( $alone->get_data() ) );
		self::assertSame( array(), self::notices(), 'nothing taken over yet' );
		// #415 (D-4077): with the script, the builder says the takeover as the add is done, at the review alone.
		self::assertSame( 'The build is in your cart. The deck already in your cart is now part of this build.', $this->review()['review']['added'] );
		$this->complete();
		$printed = array_filter( WC()->cart->get_cart(), static fn( array $item ): bool => isset( $item[ GraphicLineKeys::CART ] ) );
		self::assertCount( 1, $printed, 'one printed deck, the complete\'s' );
		self::assertSame( 'deck', array_values( $printed )[0][ Options::CART_SLOT ] ?? null );
		// #432 (D-4238): the builder said it; the Store API's add leaves no notice in the session, which any page that
		// prints the shop's notices showed next, wherever the shopper went.
		self::assertSame( array(), self::notices(), 'nothing left for the next page' );
		self::assertSame( 'The build is in your cart.', $this->review()['review']['added'], 'nothing left to take over' );
	}

	// #415 (D-4077): the plain form's add of the complete says the takeover too, in the shop's notices.
	public function test_the_complete_by_the_plain_form_says_it_takes_the_deck_alone_over(): void {
		$this->placed();
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
		$this->deckForm( array( 'proof' => '1', 'rights' => '1' ) );
		self::assertSame( array( self::TOKEN ), self::printed() );
		wc_clear_notices();
		$this->nextRequest();
		$this->form(
			array(
				'picks'  => $this->picks(),
				'proof'  => '1',
				'rights' => '1',
			)
		);
		self::assertCount( 1, self::printed(), 'one printed deck, the complete\'s' );
		self::assertSame( array( 'The deck already in your cart is now part of this build.' ), self::notices() );
	}

	// The 1.13.0 audit's TST-1: every case used one graphic, so a takeover of any deck bought alone, whatever it
	// carried, passed. A complete, or a deck alone again, takes over only the line with its own graphic.
	public function test_only_the_line_with_the_same_graphic_is_taken_over(): void {
		$other = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';
		$this->graphic( $other, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
		$alone = array(
			'id'     => $this->parts['deck'],
			'cbuild' => array(
				'alone'  => $this->kit,
				'proof'  => true,
				'rights' => true,
			),
		);
		$this->placed();
		self::assertSame( 201, $this->store( $alone )->get_status() );
		$this->placed( $other );
		$again = $this->store( $alone );
		self::assertSame( 201, $again->get_status(), (string) wp_json_encode( $again->get_data() ) );
		self::assertSame( array( self::TOKEN, $other ), self::printed(), 'another graphic alone is another deck' );
		WC()->cart->remove_cart_item( (string) array_key_last( WC()->cart->get_cart() ) );
		$this->complete();
		self::assertSame( array( self::TOKEN, $other ), self::printed(), 'a complete with another graphic leaves the deck alone' );
		self::assertSame( array(), self::notices(), 'and says nothing, as a deck alone again took its own line over silently' );
	}

	// The M23 audit's F7 (D-4016): the line of a deck bought alone was taken out while the same graphic's add was still
	// being judged, so a check after the plugin's that refused it left the cart with neither line. A refused add leaves
	// the earlier line, by either route.
	public function test_a_deck_alone_added_again_and_refused_by_a_later_check_leaves_the_earlier_line(): void {
		$this->placed();
		$alone = array(
			'id'     => $this->parts['deck'],
			'cbuild' => array(
				'alone'  => $this->kit,
				'proof'  => true,
				'rights' => true,
			),
		);
		self::assertSame( 201, $this->store( $alone )->get_status() );
		$refused = static fn(): bool => false;
		add_filter( 'woocommerce_add_to_cart_validation', $refused, 50 );
		try {
			$this->nextRequest();
			self::assertSame( 400, $this->store( $alone )->get_status(), 'a later check refuses the add' );
			self::assertSame( array( self::TOKEN ), self::printed(), 'the Store API: the earlier line kept' );
			$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
			$this->nextRequest();
			$this->deckForm( array( 'proof' => '1', 'rights' => '1' ) );
			self::assertSame( array( self::TOKEN ), self::printed(), 'the form: the earlier line kept' );
		} finally {
			remove_filter( 'woocommerce_add_to_cart_validation', $refused, 50 );
		}
		self::assertSame( array( 1 ), array_values( array_column( WC()->cart->get_cart(), 'quantity' ) ), 'one deck' );
	}

	/**
	 * Add through the Store API, at the address the builder's script asks, as WooCommerce tells a Store API request by
	 * it (`WooCommerce::is_store_api_request()`, includes/class-woocommerce.php:720, #432).
	 *
	 * @param array<string, mixed> $body The request's body.
	 */
	protected function store( array $body ): WP_REST_Response {
		$was                    = $_SERVER['REQUEST_URI'] ?? null;
		$_SERVER['REQUEST_URI'] = '/wp-json/wc/store/v1/cart/add-item';
		try {
			return parent::store( $body );
		} finally {
			if ( null === $was ) {
				unset( $_SERVER['REQUEST_URI'] );
			} else {
				$_SERVER['REQUEST_URI'] = $was;
			}
		}
	}

	/**
	 * The graphic placed on the kit's deck at Fit to deck, as the editor places it (the 1.14.0 audit's TPHP-10).
	 *
	 * @param string $token The graphic, or the test's own.
	 */
	private function placed( string $token = self::TOKEN ): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], $token, Frame::Fit );
	}

	/**
	 * The complete added by the Store API with its picks, the proof and the rights ticked, and taken.
	 */
	private function complete(): void {
		$complete = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array(
					'picks'  => $this->picks(),
					'proof'  => true,
					'rights' => true,
				),
			)
		);
		self::assertSame( 201, $complete->get_status(), (string) wp_json_encode( $complete->get_data() ) );
	}

	/**
	 * The shop's information notices, as their words.
	 *
	 * @return list<string>
	 */
	private static function notices(): array {
		return array_values( array_map( static fn( array $notice ): string => html_entity_decode( (string) $notice['notice'], ENT_QUOTES ), wc_get_notices( 'notice' ) ) );
	}

	/**
	 * The graphics the cart's lines carry, in its order.
	 *
	 * @return list<string>
	 */
	private static function printed(): array {
		$tokens = array();
		foreach ( WC()->cart->get_cart() as $item ) {
			$line = GraphicLine::read( $item[ GraphicLineKeys::CART ] ?? null );
			if ( null !== $line ) {
				$tokens[] = $line->token;
			}
		}
		return $tokens;
	}

	// The 1.13.0 audit's SEC-1: the add held the deck alone to one, but its line's quantity could be changed after, by
	// the Store API's update-item and the classic cart's Update cart, as LineHooks passes a line of no build through.
	// D-3810: one deck whatever quantity is asked.
	public function test_the_deck_alone_stays_one_deck_when_its_quantity_is_changed_on_either_route(): void {
		$this->placed();
		$added = $this->store(
			array(
				'id'     => $this->parts['deck'],
				'cbuild' => array(
					'alone'  => $this->kit,
					'proof'  => true,
					'rights' => true,
				),
			)
		);
		self::assertSame( 201, $added->get_status(), (string) wp_json_encode( $added->get_data() ) );
		$key = (string) array_key_first( WC()->cart->get_cart() );
		self::assertFalse( array_column( $added->get_data()['items'], null, 'key' )[ $key ]['quantity_limits']->editable, 'the Cart block shows no stepper' );
		$request = new WP_REST_Request( 'POST', '/wc/store/v1/cart/update-item' );
		$request->set_header( 'Content-Type', 'application/json' );
		$request->set_body( (string) wp_json_encode( array( 'key' => $key, 'quantity' => 3 ) ) );
		$updated = rest_get_server()->dispatch( $request );
		self::assertSame( 400, $updated->get_status(), (string) wp_json_encode( $updated->get_data() ) );
		self::assertSame( 1, WC()->cart->get_cart()[ $key ]['quantity'], 'one deck by the Store API' );
		// The classic cart's Update cart reads the quantity through this filter, and skips a line it leaves as it was
		// (includes/class-wc-form-handler.php:1129-1131 in WooCommerce 11.4.0).
		self::assertSame( 1, apply_filters( 'woocommerce_stock_amount_cart_item', 3, $key ), 'one deck by the classic cart' );
		self::assertSame( 0, apply_filters( 'woocommerce_stock_amount_cart_item', 0, $key ), 'its line can still be taken out' );
		$plain = $this->store( array( 'id' => $this->deck( '8.5000' ) ) );
		self::assertSame( 201, $plain->get_status(), (string) wp_json_encode( $plain->get_data() ) );
		$blank = (string) array_key_last( WC()->cart->get_cart() );
		self::assertSame( 3, apply_filters( 'woocommerce_stock_amount_cart_item', 3, $blank ), 'a plain blank takes any quantity' );
	}

	// The 1.13.0 audit's TST-2: no test added a variable deck. The Store API names a variation by its product and its
	// attributes, which WooCommerce turns into the variation's ID only after the add's data filter, and the plain form
	// sends the variation's ID beside its product's. A variable deck that takes a graphic is refused bare, and goes alone
	// with its graphic, by each way in.
	public function test_a_variable_deck_is_refused_bare_and_goes_alone_with_its_graphic_by_either_route(): void {
		[ $parent, $variation ] = $this->variableDeck();
		$bare                   = 'This deck is sold only with your artwork. Use Add artwork to this board on its page.';
		$named                  = array(
			'id'        => $parent,
			'variation' => array(
				array(
					'attribute' => 'Size',
					'value'     => '8.5',
				),
			),
		);
		foreach ( array( $named, array( 'id' => $variation ) ) as $add ) {
			$refused = $this->store( $add );
			self::assertSame( 400, $refused->get_status(), 'bare: ' . wp_json_encode( $refused->get_data() ) );
			self::assertSame( $bare, $refused->get_data()['message'] ?? null );
		}
		$this->service( ArtPlacing::class )->place( $this->kit, $variation, self::TOKEN, Frame::Fit );
		$alone = array(
			'cbuild' => array(
				'alone'  => $this->kit,
				'proof'  => true,
				'rights' => true,
			),
		);
		foreach ( array( 'by its product and its attributes' => $named, 'by its ID' => array( 'id' => $variation ) ) as $why => $add ) {
			WC()->cart->empty_cart();
			$added = $this->store( $add + $alone + array( 'quantity' => 2 ) );
			self::assertSame( 201, $added->get_status(), $why . ': ' . wp_json_encode( $added->get_data() ) );
			$lines = array_values( WC()->cart->get_cart() );
			self::assertCount( 1, $lines, $why );
			self::assertSame( $variation, $lines[0]['variation_id'], $why );
			self::assertSame( 1, $lines[0]['quantity'], $why . ': one printed deck' );
			self::assertSame( $variation, GraphicLine::read( $lines[0][ GraphicLineKeys::CART ] ?? null )?->deck, $why . ': the graphic goes with the deck' );
		}
		WC()->cart->empty_cart();
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
		$_REQUEST['add-to-cart']        = (string) $parent;
		$_REQUEST['variation_id']       = (string) $variation;
		$_REQUEST['attribute_size']     = '8.5';
		$_REQUEST['quantity']           = '2';
		$_POST                          = array(
			'quantity'       => '2',
			'variation_id'   => (string) $variation,
			'attribute_size' => '8.5',
			'cbuild'         => wp_slash( array( 'alone' => (string) $this->kit, 'proof' => '1', 'rights' => '1' ) ),
		);
		WC_Form_Handler::add_to_cart_action();
		unset( $_REQUEST['variation_id'], $_REQUEST['attribute_size'] );
		$lines = array_values( WC()->cart->get_cart() );
		self::assertCount( 1, $lines, 'by the plain form: ' . wp_json_encode( self::errors() ) );
		self::assertSame( 1, $lines[0]['quantity'], 'by the plain form: one printed deck' );
		self::assertSame( $variation, GraphicLine::read( $lines[0][ GraphicLineKeys::CART ] ?? null )?->deck, 'by the plain form' );
	}

	/**
	 * A variable deck in the kit's deck step, taking the shopper's graphic, with one size: 8.5 by 32 in.
	 *
	 * @return array{int, int} The product's ID and its variation's.
	 */
	private function variableDeck(): array {
		$deck = wc_get_product( $this->parts['deck'] );
		self::assertNotFalse( $deck );
		$size = new WC_Product_Attribute();
		$size->set_name( 'Size' );
		$size->set_options( array( '8.5' ) );
		$size->set_visible( true );
		$size->set_variation( true );
		$product = new WC_Product_Variable();
		$product->set_name( 'Variable deck' );
		$product->set_status( 'publish' );
		$product->set_attributes( array( $size ) );
		$product->set_category_ids( $deck->get_category_ids() );
		$product->update_meta_data( GraphicKeys::DECK, 'yes' );
		$parent    = $product->save();
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $parent );
		$variation->set_status( 'publish' );
		$variation->set_regular_price( '70' );
		$variation->set_attributes( array( 'size' => '8.5' ) );
		$variation->update_meta_data( Options::META_SPECS, array( 'deck_width' => '8.5000', 'deck_length' => '32.0000', 'hole_pattern' => 'new_school' ) );
		$id = $variation->save();
		WC_Product_Variable::sync( $parent );
		$this->service( SpecIndexer::class )->index( $parent );
		$this->service( SpecIndexer::class )->index( $id );
		return array( $parent, $id );
	}

	/**
	 * Start the next request: `DeckAloneLines` keeps the lines one request judged, and no request of a shop's judges
	 * three adds, so a later add found nothing an earlier one left (the 1.13.0 audit's TST-9).
	 */
	private function nextRequest(): void {
		$this->container()->set( DeckAloneLines::class, new DeckAloneLines() );
	}

	/**
	 * The deck's plain form, posted to its page.
	 *
	 * @param array<string, string> $ticks    The confirmations.
	 * @param string                $quantity How many the post asks for.
	 */
	private function deckForm( array $ticks, string $quantity = '1' ): void {
		$_REQUEST['add-to-cart'] = (string) $this->parts['deck'];
		$_REQUEST['quantity']    = $quantity;
		$_POST['quantity']       = $quantity;
		$_POST['cbuild']         = wp_slash( array( 'alone' => (string) $this->kit ) + $ticks );
		WC_Form_Handler::add_to_cart_action();
	}
}
