<?php
/**
 * A deck that takes the shopper's graphic goes to the cart only with it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Cart\ArtRequiredHooks;
use CreativeBranding\SkateboardBuilder\Cart\GraphicCartHooks;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use WC_Form_Handler;

/**
 * #373, Zach's calls of 20 Dec (D-3808): a deck that takes the shopper's graphic, in a kit that offers one, is sold
 * only with the shopper's artwork. The server refuses a complete on it with none placed, and the deck added on its
 * own, on the plain form's post and the Store API's add, never the browser alone; the review names Add your artwork
 * as the missing piece, linked to the deck step, and holds Add to cart. A plain blank, and a kit with the switch off,
 * go to the cart as before.
 */
final class ArtRequiredCartTest extends CartTestCase {

	use PlacesGraphics;

	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** An 8.5 by 32 in deck's art at 300 DPI. */
	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	public function set_up(): void {
		parent::set_up();
		$this->service( GraphicCartHooks::class )->register();
		$this->service( ArtRequiredHooks::class )->register();
		$this->visitorOnTheKit( self::VISITOR );
		$this->graphic( self::TOKEN, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
	}

	public function tear_down(): void {
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
		unset( $_REQUEST['add-to-cart'], $_REQUEST['quantity'] );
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
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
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
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$placed = $this->review();
		self::assertFalse( $placed['errors']['shown'], 'with the graphic placed nothing is missing' );
		self::assertTrue( $placed['review']['addable'] );
		$this->offer( false );
		WC()->session->set( GraphicKeys::PLACED, null );
		self::assertTrue( $this->review()['review']['addable'], 'a kit that offers none' );
	}
}
