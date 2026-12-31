<?php
/**
 * A build with the shopper's own graphic: the proof, the confirmations, the deck's cart line and its order line.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\ChequeCheckout;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use WC_Order;
use WC_Order_Item_Product;

/**
 * Spec: Proof, rights, approval and the print file (A3). The review shows the proof where a graphic is placed; Add to
 * cart is refused in words until both confirmations are ticked, on a deck that takes the graphic and sharp enough to
 * print; then the deck's own cart line carries the graphic and the returns notice, and its order line keeps it with a
 * review waiting, the order holding the graphic (D-2202 to D-2205).
 */
final class GraphicCheckoutTest extends CartTestCase {

	use ChequeCheckout;
	use PlacesGraphics;

	/** The visitor's session token. */
	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** Their graphic: an 8.5 by 32 in deck's art at 300 DPI. */
	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	/** A graphic too small to print on a deck: 100 by 400 pixels. */
	private const SOFT = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

	/** From 1.11.0, one in the soft band fitted to the deck: 1,300 by 5,000 pixels, about 150 DPI (#323). */
	private const MID = 'cccccccccccccccccccccccccccccccc';

	public function set_up(): void {
		parent::set_up();
		$this->visitorOnTheKit( self::VISITOR );
		$owner = GraphicOwner::session( self::VISITOR )->key;
		$this->graphic( self::TOKEN, $owner, 2550, 9600 );
		$this->graphic( self::SOFT, $owner, 100, 400 );
		$this->graphic( self::MID, $owner, 1300, 5000 );
		$this->chequesOn();
	}

	public function tear_down(): void {
		self::forgetVisitor();
		$this->stopCheques();
		$_POST = array();
		unset( $_SERVER['HTTP_SEC_FETCH_SITE'] );
		parent::tear_down();
	}

	public function test_the_review_shows_the_proof_where_a_graphic_is_placed_and_nothing_where_none_is(): void {
		self::assertFalse( $this->proof()['shown'], 'no graphic, no proof' );
		self::assertFalse( $this->view()['picture']['turned'], 'no graphic: the review opens underneath (F27)' );
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$proof = $this->proof();
		self::assertTrue( $proof['shown'] );
		// #442 (D-4273): the graphic is shown once at the review, in the proof; the stage's board opens on its top.
		// This deck has no layer image, so no top to show (F27): it stays underneath; proof.spec.ts reads a deck with one.
		$picture = $this->view()['picture'];
		self::assertSame( $picture['turnable'], $picture['turned'], 'the board on its top beside the proof, where it has one' );
		self::assertFalse( $this->view( 'trucks' )['picture']['turned'], 'a step keeps its own side' );
		self::assertFalse( $proof['white'], 'white shows the wood by default (D-2200)' );
		self::assertStringContainsString( 'cbuild/v1/graphics/' . self::TOKEN, rawurldecode( $proof['src'] ), 'the route to the graphic, whatever the permalinks' );
		self::assertStringContainsString( 'aspect-ratio', $proof['styles']['frame'] );
		self::assertSame( 'Your own graphic adds 21 days, for the shop to check it and print the deck.', $proof['lead'] );
		self::assertSame( 'A one-off deck can\'t be returned unless it arrives faulty.', $proof['returns'] );
		self::assertSame(
			array(
				'proof'  => 'cbuild[proof]',
				'rights' => 'cbuild[rights]',
				'soft'   => 'cbuild[soft]',
			),
			$proof['fields']
		);
		self::assertFalse( $proof['soft'], 'sharp: the box\'s sentence says nothing of a soft print' );
		// The review's link back to the editor (#442): the deck step's address.
		self::assertStringContainsString( 'step%5D=deck', str_replace( '[', '%5B', str_replace( ']', '%5D', $proof['change'] ) ) );
		self::assertSame( '', $proof['asked'], 'nothing posted, nothing asked' );
		self::assertFalse( $this->proof( 'deck' )['shown'], 'the proof is the review\'s' );
		// #442 (D-4272): the editor's deck draws white as the shop prints it, as the proof does.
		self::assertTrue( $this->view( 'deck' )['graphic']['wood'], 'the editor shows the wood' );
		self::storeSettings( array( 'graphic_white' => 'white', 'graphic_lead_days' => 0 ) );
		self::assertFalse( $this->view( 'deck' )['graphic']['wood'], 'white prints white in the editor too' );
		$proof = $this->proof();
		self::assertTrue( $proof['white'] );
		self::assertSame( 'White in your graphic prints white.', $proof['prints'] );
		self::assertFalse( $proof['hasLead'], 'no days added, no line' );
	}

	public function test_the_store_api_refuses_the_build_in_words_until_both_are_confirmed(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		// From 1.16.0 `proof` alone confirms it (#442, D-4270), which the one box's test adds.
		foreach ( array( array(), array( 'rights' => true ), array( 'proof' => false, 'rights' => true ) ) as $ticked ) {
			$this->unconfirmed( $ticked );
		}
		$added = $this->store( $this->body( array( 'proof' => true, 'rights' => true ) ) );
		self::assertSame( 201, $added->get_status(), (string) wp_json_encode( $added->get_data() ) );
		$deck = $this->deckLine();
		self::assertSame(
			array(
				'token'  => self::TOKEN,
				'kit'    => $this->kit,
				'deck'   => $this->parts['deck'],
				'at'     => $this->placed()->written(),
				'dpi'    => 300,
				'width'  => $deck[ GraphicLineKeys::CART ]['width'],
				'length' => $deck[ GraphicLineKeys::CART ]['length'],
				'holes'  => $deck[ GraphicLineKeys::CART ]['holes'],
			),
			$deck[ GraphicLineKeys::CART ]
		);
		// The deck's truck holes as sold, which staff's proof draws (walkthrough D-8, D-2827).
		self::assertCount( 8, $deck[ GraphicLineKeys::CART ]['holes'], 'four a truck' );
		self::assertGreaterThan( 25400 * 8, $deck[ GraphicLineKeys::CART ]['width'] );
		$said = wc_get_formatted_cart_item_data( $deck, true );
		self::assertStringContainsString( 'Your own graphic', $said );
		// The days the graphic adds, as the proof said them and the order's line will (ALL-S-1, D-2904).
		self::assertStringContainsString( 'Printed once the shop approves it. A one-off deck can\'t be returned unless it arrives faulty. The graphic adds 21 days, for the shop to check it and print the deck.', html_entity_decode( $said, ENT_QUOTES ) );
		// Cowork's 1.10.0 review (#352, D-3257): the note is marked up with a class of the builder's own, which a theme or
		// Creative Checkout styles, in the classic cart and through the Store API, whatever the label's language.
		$note = '<span class="cbuild-graphic-note">Printed once the shop approves it.';
		self::assertStringContainsString( $note, html_entity_decode( wc_get_formatted_cart_item_data( $deck ), ENT_QUOTES ), 'the classic cart' );
		$store = rest_get_server()->dispatch( new \WP_REST_Request( 'GET', '/wc/store/v1/cart' ) )->get_data();
		self::assertIsArray( $store );
		$shown = array();
		foreach ( (array) $store['items'] as $item ) {
			foreach ( (array) ( $item['item_data'] ?? array() ) as $data ) {
				$shown[] = html_entity_decode( (string) ( ( (array) $data )['display'] ?? '' ), ENT_QUOTES );
			}
		}
		self::assertNotSame( array(), array_filter( $shown, static fn( string $display ): bool => str_starts_with( $display, $note ) ), 'the Store API, for the Cart and Checkout blocks' );
		self::storeSettings( array( 'graphic_lead_days' => 0 ) );
		$said = html_entity_decode( wc_get_formatted_cart_item_data( $deck, true ), ENT_QUOTES );
		self::assertStringContainsString( 'A one-off deck can\'t be returned unless it arrives faulty.', $said );
		self::assertStringNotContainsString( 'graphic adds', $said, 'no days added, none said' );
		foreach ( WC()->cart->get_cart() as $line ) {
			if ( 'deck' !== ( $line[ Options::CART_SLOT ] ?? null ) ) {
				self::assertArrayNotHasKey( GraphicLineKeys::CART, $line, 'only the deck\'s line carries it' );
			}
		}
	}

	// The release audit's ALL-S-1 (D-2904): the proof and the approved email say the days a one-off deck adds, and the
	// two delivery filters were told nothing of them, so a plugin that dates a build was that many days early. Both are
	// given `graphic_lead_days`, after 1.4.0's key: the shop's setting where a graphic is placed on the build's deck, at
	// any step and assembled or not, and 0 where none is.
	public function test_both_delivery_filters_are_given_the_days_a_placed_graphic_adds(): void {
		$given = array();
		self::hearDelivery( $given );
		$ask = function ( array $more = array() ) use ( &$given ): array {
			$given   = array();
			$request = new \WP_REST_Request( 'GET', '/cbuild/v1/kits/' . $this->kit . '/state' );
			$request->set_query_params( $more + array( 'picks' => $this->picks() ) );
			self::assertSame( 200, rest_get_server()->dispatch( $request )->get_status() );
			self::assertSame( $given['cbuild_arrival_estimate'] ?? null, $given['cbuild_delivery_line'] ?? null, 'the same for both' );
			self::assertIsArray( $given['cbuild_delivery_line'] ?? null );
			return $given['cbuild_delivery_line'];
		};

		$context = $ask();
		self::assertSame( array( 'kit', 'assembly', 'lead_time', 'total', 'decimals', 'lead_days', 'parts', 'quantities', 'replace', 'graphic_lead_days' ), array_keys( $context ), 'the keys as they were, then 1.10.0\'s' );
		self::assertSame( 0, $context['graphic_lead_days'], 'no graphic placed' );

		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		self::assertSame( 21, $ask()['graphic_lead_days'], 'a graphic placed: the shop\'s days, 21 unless it sets another' );
		$apart = $ask( array( 'assembly' => '0' ) );
		self::assertSame( array( false, '', 21 ), array( $apart['assembly'], $apart['lead_days'], $apart['graphic_lead_days'] ), 'a build not assembled has no assembly time, and the deck is still printed' );
		self::assertSame( 21, $ask( array( 'step' => 'deck' ) )['graphic_lead_days'], 'at any step' );

		self::storeSettings( array( 'graphic_lead_days' => 7 ) );
		self::assertSame( 7, $ask()['graphic_lead_days'], 'the setting as it is now' );
		self::storeSettings( array( 'graphic_lead_days' => 0 ) );
		self::assertSame( 0, $ask()['graphic_lead_days'], 'a shop whose one-off decks add none' );

		self::storeSettings( array( 'graphic_lead_days' => 7 ) );
		$this->offer( false );
		self::assertSame( 0, $ask()['graphic_lead_days'], 'a kit that offers no graphic holds none' );
	}

	// A build sent with another deck, one that takes no graphic, holds none, as the editor shows none on it (1.9.0's
	// D-2221): it goes to the cart as any build does, and its deck's line carries no graphic (D-2501).
	public function test_a_graphic_too_soft_to_print_is_refused_and_a_deck_that_takes_none_goes_without_it(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::SOFT, Frame::Fill );
		$soft = $this->store( $this->body( array( 'proof' => true, 'rights' => true ) ) );
		self::assertSame( 'cbuild_graphic_too_soft', $soft->get_data()['code'] ?? null );
		self::assertSame( 400, $soft->get_status(), 'what was sent can\'t be taken as it is (D-3024)' );
		self::assertSame( array(), self::builds() );
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$plain = $this->deck( '8.5000' );
		$body  = $this->body( array() );
		$body['cbuild']['picks']['deck'] = $plain;
		$other = $this->store( $body );
		self::assertSame( 201, $other->get_status(), (string) wp_json_encode( $other->get_data() ) );
		self::assertArrayNotHasKey( GraphicLineKeys::CART, $this->deckLine() );
	}

	// The pre-audit walkthrough's defect 7 (D-3300): a graphic under the floor was refused at Add to cart with a 400,
	// the page reloaded and the shopper was told nothing; 1.10.0's under 150 DPI was the same. The review now says why
	// in its error summary, linked to the deck step, the title says Error first, and Add to cart, the bar's and Quick
	// Look's are held, with and without the script, while Save build is not.
	public function test_the_review_says_why_a_graphic_under_the_floor_cant_go_to_the_cart_and_holds_add_to_cart(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::SOFT, Frame::Fill );
		$view = $this->review();
		self::assertSame( 'low', $view['proof']['band'] );
		$said = 'Your graphic is too low in resolution to print at this size. On the deck step, Smaller or Fit to deck makes it sharper.';
		self::assertSame( $said, $view['proof']['refused'] );
		self::assertTrue( $view['errors']['shown'] );
		self::assertSame( $said, end( $view['errors']['items'] )['text'] );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=deck', str_replace( 'cbuild[step]', 'cbuild%5Bstep%5D', end( $view['errors']['items'] )['url'] ), 'it links to the deck step' );
		self::assertStringStartsWith( 'Error: ', $view['title'] );
		self::assertFalse( $view['review']['addable'] );
		self::assertTrue( $view['review']['ready'], 'Save build is not held' );
		self::assertTrue( $view['bar']['next']['disabled'] );
		self::assertNull( $view['review']['banner'] );
		// Cowork's 1.11.0 review, #364 (D-3710): at Fit to deck, as every upload starts, Fit to deck makes it no sharper, so
		// the summary gives the proof's advice, Smaller alone (D-3297).
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::SOFT, Frame::Fit );
		$fitted = $this->review();
		$alone  = 'Your graphic is too low in resolution to print at this size. On the deck step, Smaller makes it sharper.';
		self::assertSame( 'low', $fitted['proof']['band'] );
		self::assertSame( $alone, $fitted['proof']['refused'] );
		self::assertSame( $alone, end( $fitted['errors']['items'] )['text'] );
		self::assertStringEndsWith( 'Smaller makes it sharper.', $fitted['proof']['resolution'], 'the proof under it says the same' );
		// Another graphic, which prints: nothing is said and Add to cart is not held.
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$fit = $this->review();
		self::assertSame( '', $fit['proof']['refused'] );
		self::assertFalse( $fit['errors']['shown'] );
		self::assertTrue( $fit['review']['addable'] );
		self::assertFalse( $fit['bar']['next']['disabled'] );
	}

	// #323 (D-3171, D-3182): from the shop's floor, 100 unless it sets another, to 199 DPI a graphic may be ordered once
	// the shopper ticks the third box, that it may print a little soft; the server checks it, and a sharp graphic
	// needs none. Under the floor it is refused, ticked or not.
	public function test_a_soft_graphic_is_refused_until_the_third_box_is_ticked_and_the_shops_floor_moves_the_line(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::MID, Frame::Fit );
		$proof = $this->proof();
		self::assertSame( 'soft', $proof['band'] );
		self::assertTrue( $proof['soft'], 'the third box is shown' );
		self::assertStringStartsWith( 'It may print a little soft: ', $proof['resolution'] );
		foreach ( array( array(), array( 'soft' => false ), array( 'proof' => true, 'rights' => true ), array( 'proof' => true, 'rights' => true, 'soft' => false ), array( 'soft' => true ) ) as $ticked ) {
			$this->unconfirmed( $ticked );
		}
		$added = $this->store( $this->body( array( 'proof' => true, 'rights' => true, 'soft' => true ) ) );
		self::assertSame( 201, $added->get_status(), (string) wp_json_encode( $added->get_data() ) );
		self::assertSame( self::MID, $this->deckLine()[ GraphicLineKeys::CART ]['token'] );
		self::assertLessThan( 200, $this->deckLine()[ GraphicLineKeys::CART ]['dpi'] );
		// Read where the box would be kept: the deck line carries the graphic, the kit line the build. The deck line has
		// no build, so the check this replaced read an empty list and could not fail (the 1.11.0 audit's ALL-L2-3).
		self::assertArrayNotHasKey( 'soft', $this->deckLine()[ GraphicLineKeys::CART ], 'the box is the request\'s, not the graphic\'s' );
		self::assertArrayNotHasKey( 'soft', $this->cartKitLine()[ Options::CART_BUILD ], 'nor the build\'s' );
		WC()->cart->empty_cart();

		self::storeSettings( array( 'graphic_least_dpi' => 199 ) );
		$floored = $this->store( $this->body( array( 'proof' => true, 'rights' => true, 'soft' => true ) ) );
		self::assertSame( 'cbuild_graphic_too_soft', $floored->get_data()['code'] ?? null, 'under the shop\'s floor, ticked or not' );
		self::assertSame( 'low', $this->proof()['band'] );
		self::assertFalse( $this->proof()['soft'] );
		self::assertSame( array(), self::builds() );
		self::storeSettings( array( 'graphic_least_dpi' => 100 ) );
	}

	public function test_the_form_without_the_script_needs_the_third_box_for_a_soft_graphic(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::MID, Frame::Fit );
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
		$ticked = array(
			'picks'  => array_map( 'strval', $this->picks() ),
			'proof'  => '1',
			'rights' => '1',
		);
		$this->form( $ticked );
		self::assertSame( array(), self::builds() );
		self::assertStringContainsString( 'Tick the box to say', html_entity_decode( implode( ' ', array_column( wc_get_notices( 'error' ), 'notice' ) ), ENT_QUOTES ) );
		wc_clear_notices();
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'cross-site';
		$this->form( $ticked + array( 'soft' => '1' ) );
		self::assertSame( array(), self::builds(), 'another site\'s form confirms nothing, the third box too' );
		wc_clear_notices();
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
		$this->form( $ticked + array( 'soft' => '1' ) );
		self::assertCount( 1, self::builds() );
		self::assertSame( self::MID, $this->deckLine()[ GraphicLineKeys::CART ]['token'] );
	}

	public function test_the_form_without_the_script_is_refused_in_a_notice_and_added_once_ticked(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$this->form( array( 'picks' => array_map( 'strval', $this->picks() ) ) );
		self::assertSame( array(), self::builds() );
		self::assertStringContainsString( 'Tick the box to say', html_entity_decode( implode( ' ', array_column( wc_get_notices( 'error' ), 'notice' ) ), ENT_QUOTES ) );
		wc_clear_notices();
		$ticked = array(
			'picks'  => array_map( 'strval', $this->picks() ),
			'proof'  => '1',
			'rights' => '1',
		);
		// The release audit's SEC-9 (D-2838): the classic form has no nonce, so its ticks count only from the shop's own
		// pages. A form another site posts with the shopper's session is read as not ticked.
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'cross-site';
		$this->form( $ticked );
		self::assertSame( array(), self::builds(), 'another site\'s form confirms nothing' );
		self::assertStringContainsString( 'Tick the box to say', html_entity_decode( implode( ' ', array_column( wc_get_notices( 'error' ), 'notice' ) ), ENT_QUOTES ) );
		wc_clear_notices();
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
		$this->form( $ticked );
		self::assertCount( 1, self::builds() );
		self::assertSame( self::TOKEN, $this->deckLine()[ GraphicLineKeys::CART ]['token'] );
	}

	// #442 (D-4270): one box in place of up to three. It posts `proof`, which answers for the rights; a 1.15.0 page's
	// fields still add the build, and rights sent as not given still refuse it.
	public function test_the_one_box_adds_a_sharp_build_and_a_previous_releases_three_fields_still_do(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		foreach ( array( array(), array( 'rights' => true ), array( 'proof' => true, 'rights' => false ) ) as $ticked ) {
			$this->unconfirmed( $ticked );
		}
		$added = $this->store( $this->body( array( 'proof' => true ) ) );
		self::assertSame( 201, $added->get_status(), (string) wp_json_encode( $added->get_data() ) );
		self::assertSame( self::TOKEN, $this->deckLine()[ GraphicLineKeys::CART ]['token'] );
		WC()->cart->empty_cart();
		$added = $this->store( $this->body( array( 'proof' => true, 'rights' => true ) ) );
		self::assertSame( 201, $added->get_status(), '1.15.0\'s two fields' );
	}

	// #442: in the soft band the box's sentence says it may print a little soft, and `soft` goes with it. A page drawn
	// while the graphic printed sharp sends no `soft`, so the server asks again, by the soft sentence.
	public function test_in_the_soft_band_the_one_box_goes_with_soft_and_a_page_drawn_sharp_is_asked_again(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::MID, Frame::Fit );
		$this->unconfirmed( array( 'proof' => true ) );
		$added = $this->store( $this->body( array( 'proof' => true, 'soft' => true ) ) );
		self::assertSame( 201, $added->get_status(), (string) wp_json_encode( $added->get_data() ) );
		WC()->cart->empty_cart();
		$added = $this->store( $this->body( array( 'proof' => true, 'rights' => true, 'soft' => true ) ) );
		self::assertSame( 201, $added->get_status(), '1.15.0\'s three fields' );
	}

	// #442: the plain form's add refused for the box unticked draws the review with the box named in its error summary,
	// linked to it, and the title saying Error; Add to cart is not held, as ticking the box is the fix.
	public function test_the_review_names_the_box_in_its_error_summary_after_the_form_was_refused_for_it(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
		$_POST['add-to-cart']           = (string) $this->kit;
		$this->form( array( 'picks' => array_map( 'strval', $this->picks() ) ) );
		self::assertSame( array(), self::builds() );
		wc_clear_notices();
		$view   = $this->view();
		$errors = $view['errors'];
		self::assertTrue( $errors['shown'] );
		self::assertTrue( $errors['focus'], 'the summary takes focus: it stopped the add' );
		$said = end( $errors['items'] );
		self::assertSame( 'Tick the box to say you have checked how your graphic prints and that you may print it.', $said['text'] );
		self::assertStringEndsWith( '#cbuild-proof-confirm', $said['url'] );
		self::assertStringStartsWith( 'Error: ', $view['title'] );
		self::assertTrue( $view['review']['addable'], 'Add to cart is not held' );
		$_POST['cbuild'] = array( 'picks' => array_map( 'strval', $this->picks() ), 'proof' => '1' );
		self::assertFalse( $this->view()['errors']['shown'], 'ticked, nothing asked' );
		$_POST = array( 'cbuild' => array( 'picks' => array_map( 'strval', $this->picks() ) ) );
		self::assertFalse( $this->view()['errors']['shown'], 'Save build\'s post adds nothing, so asks nothing' );
	}

	public function test_the_order_keeps_the_graphic_on_the_decks_line_with_a_review_waiting_and_holds_it(): void {
		$id    = $this->checkedOut();
		$order = wc_get_order( $id );
		self::assertInstanceOf( WC_Order::class, $order );
		$kept  = array();
		$keys  = array();
		$shown = '';
		foreach ( $order->get_items() as $item ) {
			self::assertInstanceOf( WC_Order_Item_Product::class, $item );
			$line = $item->get_meta( GraphicLineKeys::LINE, true );
			if ( '' !== $line ) {
				$kept[] = array( $item->get_product_id(), $line['token'], $item->get_meta( GraphicLineKeys::REVIEW, true )['state'], count( $line['holes'] ?? array() ) );
			}
			// ALL-L-1 (D-2953): every line is read, the deck's among them, where the first is the kit's. WooCommerce
			// shows a shopper no array, whatever its key, so what holds the graphic's meta out of the order's pages
			// and emails is each key's underscore: a file name or a reason kept under a bare key would be printed.
			$shown .= wc_display_item_meta( $item, array( 'echo' => false ) );
			foreach ( $item->get_meta_data() as $meta ) {
				if ( str_contains( $meta->key, 'cbuild_graphic' ) ) {
					$keys[ $item->get_product_id() ][] = $meta->key;
				}
			}
		}
		self::assertSame( array( array( $this->parts['deck'], self::TOKEN, 'pending', 8 ) ), $kept, 'with its holes' );
		self::assertSame( $id, $this->service( GraphicStore::class )->find( self::TOKEN )?->order, 'the order holds the graphic' );
		self::assertSame( array( $this->parts['deck'] => array( '_cbuild_graphic_line', '_cbuild_graphic_review', '_cbuild_graphic_lead_days' ) ), $keys, 'on the deck\'s line alone, each key hidden' );
		self::assertStringNotContainsString( self::TOKEN, $shown, 'the shopper sees none of it' );
	}

	// Cowork's 1.10.0 review, F1 (#344): the order-received page dated the order three weeks early, as nothing kept on
	// the order said the days the graphic adds. The deck's line keeps them as the checkout promised them, a whole
	// number under a documented key, for a plugin that dates the order after checkout; the shop's later change of
	// the setting leaves an order's days as they were.
	public function test_the_decks_order_line_keeps_the_days_its_graphic_adds_as_promised_at_checkout(): void {
		$order = function (): int {
			$id = $this->checkedOut();
			WC()->cart->empty_cart();
			return $id;
		};
		$days  = static function ( int $id ): array {
			$kept = array();
			foreach ( wc_get_order( $id ) instanceof WC_Order ? wc_get_order( $id )->get_items() : array() as $item ) {
				self::assertInstanceOf( WC_Order_Item_Product::class, $item );
				$kept[ $item->get_product_id() ] = $item->get_meta( '_cbuild_graphic_lead_days', true );
			}
			return $kept;
		};
		$first = $order();
		$kept  = $days( $first );
		// A whole number, which WooCommerce reads back from its tables as a numeric string, as it does any number.
		self::assertSame( '21', $kept[ $this->parts['deck'] ] ?? null, 'the shop\'s days at checkout, 21 unless it sets another' );
		unset( $kept[ $this->parts['deck'] ] );
		self::assertSame( array( '' ), array_values( array_unique( $kept ) ), 'no other line keeps them' );
		self::storeSettings( array( 'graphic_lead_days' => 0 ) );
		self::assertSame( '0', $days( $order() )[ $this->parts['deck'] ] ?? null, 'a shop whose one-off decks add none keeps 0, so a reader adds nothing' );
		self::assertSame( '21', $days( $first )[ $this->parts['deck'] ] ?? null, 'an order placed before keeps the days it was promised' );
	}

	// A4's audit, A-1 (D-2684): a graphic carted is held by no order yet, so the shopper's delete, an upload that
	// replaces it at the count, or the retention may delete it while it waits in the cart. The checkout judges the
	// deck's line again, the classic checkout's `woocommerce_check_cart_items` and the Store API's per-line check alike,
	// and refuses it in the cart's words, so no order is made for a one-off deck whose graphic is gone. It does not
	// cover which path deleted it (`OwnGraphicsTest`, `GraphicPurgeTest`).
	public function test_the_checkout_refuses_a_deck_whose_carted_graphic_is_gone(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		self::assertSame( 201, $this->store( $this->body( array( 'proof' => true, 'rights' => true ) ) )->get_status() );
		wc_clear_notices();
		do_action( 'woocommerce_check_cart_items' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as its checkout fires it.
		self::assertSame( array(), wc_get_notices( 'error' ), 'a graphic still kept passes' );
		$deck    = $this->deckLine();
		$graphic = $this->service( GraphicStore::class )->find( self::TOKEN );
		self::assertNotNull( $graphic );
		self::assertTrue( $this->service( GraphicRemoval::class )->remove( $graphic ) );
		do_action( 'woocommerce_check_cart_items' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as its checkout fires it.
		self::assertSame( array( 'Your graphic isn\'t on this deck any more. Place it again on the deck step, or remove it.' ), array_map( static fn( array $notice ): string => html_entity_decode( (string) $notice['notice'], ENT_QUOTES ), wc_get_notices( 'error' ) ) );
		wc_clear_notices();
		try {
			do_action( 'woocommerce_store_api_validate_cart_item', $deck['data'], $deck ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as the Store API's checkout fires it.
			self::fail( 'The Store API took a deck whose graphic is gone.' );
		} catch ( RouteException $refused ) {
			self::assertSame( array( 'cbuild_graphic_not_on_deck', 409 ), array( $refused->getErrorCode(), $refused->getCode() ) );
		}
	}

	/**
	 * The proof's part of the view, for the usual build at a step.
	 *
	 * @param string $step The step shown.
	 * @return array<string, mixed>
	 */
	private function proof( string $step = 'review' ): array {
		$view = $this->view( $step );
		self::assertIsArray( $view['proof'] ?? null );
		return $view['proof'];
	}

	/**
	 * The builder's view at a step of the usual build.
	 *
	 * @param string $step The step.
	 * @return array<string, mixed>
	 */
	private function view( string $step = 'review' ): array {
		$shown = $this->service( Builder::class )->show( $this->kit, new BuildLink( $this->picks(), null, $step ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		self::assertIsArray( $shown['view'] ?? null );
		return $shown['view'];
	}

	/**
	 * The Store API refuses the usual build with the ticks given, in words, and nothing goes to the cart.
	 *
	 * @param array<string, bool> $ticked The confirmations.
	 */
	private function unconfirmed( array $ticked ): void {
		$answer = $this->store( $this->body( $ticked ) );
		self::assertSame( 400, $answer->get_status(), (string) wp_json_encode( $ticked ) );
		self::assertSame( 'cbuild_graphic_unconfirmed', $answer->get_data()['code'] ?? null );
		self::assertStringContainsString( 'Tick the box to say', html_entity_decode( (string) wp_json_encode( $answer->get_data() ), ENT_QUOTES ) );
		self::assertSame( array(), self::builds() );
	}

	/**
	 * The Store API's body for the usual build, with the ticks given.
	 *
	 * @param array<string, bool> $ticked The confirmations.
	 * @return array<string, mixed>
	 */
	private function body( array $ticked ): array {
		return array(
			'id'     => $this->kit,
			'cbuild' => array( 'picks' => $this->picks() ) + $ticked,
		);
	}

	/**
	 * The cart's kit line, its build there.
	 *
	 * @return array<string, mixed>
	 */
	private function cartKitLine(): array {
		foreach ( WC()->cart->get_cart() as $line ) {
			if ( is_array( $line[ Options::CART_BUILD ] ?? null ) ) {
				return $line;
			}
		}
		self::fail( 'No kit line.' );
	}

	/**
	 * The deck's cart line.
	 *
	 * @return array<string, mixed>
	 */
	private function deckLine(): array {
		foreach ( WC()->cart->get_cart() as $line ) {
			if ( 'deck' === ( $line[ Options::CART_SLOT ] ?? null ) ) {
				return $line;
			}
		}
		self::fail( 'No deck line.' );
	}

	/**
	 * The placement kept for the kit.
	 */
	private function placed(): Placement {
		$kept = WC()->session->get( GraphicKeys::PLACED );
		$at   = Placement::read( is_array( $kept ) ? ( $kept[ $this->kit ]['at'] ?? null ) : null );
		self::assertNotNull( $at );
		return $at;
	}

	/**
	 * Place the graphic on the deck, add the build with both confirmed, and check out by cheque.
	 *
	 * @return int The order's ID.
	 */
	private function checkedOut(): int {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		self::assertSame( 201, $this->store( $this->body( array( 'proof' => true, 'rights' => true ) ) )->get_status() );
		return $this->classic()->get_id();
	}
}
