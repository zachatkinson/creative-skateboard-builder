<?php
/**
 * Deck-alone mode on the builder (#374, D-3812 to D-3815): the deck step alone, and once a graphic is placed the
 * choice of the deck on its own or a complete built with it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\AloneMode;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Rest\StateRoute;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PlainText;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateSchema;
use WP_REST_Request;

/**
 * The deck's page opens the kit's deck step in deck-alone mode (`cbuild[_alone]=1`): the rail stops at the deck and
 * neither Next goes on; once the shopper's graphic is on the picked deck, a panel under the editor shows its proof, the
 * deck's name and price, the review's confirmations, Add this deck to cart (a plain form to the deck's page, which the
 * server judges) and Build a complete with it, which leaves the mode for the next step with the art kept.
 */
final class AloneChoiceTest extends CartTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\EditsAGraphic;
	use StateSchema;

	public function test_the_mode_shows_the_deck_step_alone_and_every_link_keeps_it(): void {
		$view = $this->view( true );
		self::assertTrue( $view['alone']['on'] );
		self::assertFalse( $view['alone']['shown'], 'no choice before a graphic is placed' );
		self::assertSame( array( 'deck' ), array_column( $view['progress'], 'key' ), 'no rail past the deck' );
		self::assertFalse( $view['bar']['next']['onStep'], 'no Next in the bar' );
		self::assertFalse( $view['bar']['next']['onReview'] );
		self::assertContains(
			array(
				'name'  => 'cbuild[_alone]',
				'value' => '1',
			),
			$view['step']['tail'],
			'the step\'s form keeps the mode'
		);
		self::assertStringContainsString( 'cbuild%5B_alone%5D=1', $view['url'] );
		self::assertStringContainsString( 'cbuild%5B_alone%5D=1', $view['graphic']['back'], 'the upload\'s plain form comes back in the mode' );
		self::assertSame( '', $view['proof']['refused'], 'no artwork asked for on the deck step' );
	}

	public function test_with_a_graphic_placed_the_panel_offers_the_deck_alone_or_a_complete(): void {
		$this->place();
		$view  = $this->view( true );
		$alone = $view['alone'];
		self::assertTrue( $alone['shown'] );
		self::assertSame( (string) get_permalink( $this->parts['deck'] ), $alone['action'], 'the deck\'s page' );
		self::assertSame(
			array(
				array(
					'name'  => 'add-to-cart',
					'value' => (string) $this->parts['deck'],
				),
				array(
					'name'  => 'quantity',
					'value' => '1',
				),
				array(
					'name'  => 'cbuild[alone]',
					'value' => (string) $this->kit,
				),
			),
			$alone['fields']
		);
		self::assertSame( 'Deck', $alone['name'] );
		self::assertSame( PlainText::of( wc_price( 70 ) ), $alone['price'] );
		self::assertSame( 'Add this deck to cart', $alone['add'] );
		self::assertSame( 'Build a complete with it', $alone['complete']['text'] );
		// Two trucks at 27, a set of wheels at 32, bearings 15, hardware 4 and grip 8: the cheapest of each slot the kit
		// requires that fits, as the build charges it. Risers are not required.
		self::assertSame( 'Parts from ' . PlainText::of( wc_price( 113 ) ), $alone['complete']['from'] );
		parse_str( (string) wp_parse_url( $alone['complete']['url'], PHP_URL_QUERY ), $followed );
		self::assertIsArray( $followed['cbuild'] );
		$complete = BuildLink::read( $followed['cbuild'] );
		self::assertSame( array( 'deck' => $this->parts['deck'] ), $complete->picks );
		self::assertSame( 'trucks', $complete->step );
		self::assertFalse( $complete->alone, 'out of the mode' );
		self::assertTrue( $view['proof']['shown'], 'the proof, as the review\'s' );
		self::assertSame( array( 'proof', 'rights', 'soft' ), array_keys( $view['proof']['fields'] ) );
	}

	// #401: on a shop whose build discount prices a part below its own price, as the demo's does, the panel, the bar,
	// the summary and the status said the deck as a part of the complete ($80.99) while the add charged its own
	// ($89.99), and the picked card said Included, a complete's word. The deck bought alone is at its own price.
	public function test_with_a_build_discount_the_mode_says_the_decks_own_price_as_the_add_charges_it(): void {
		update_option( Options::SETTINGS, array( 'build_discount' => '10' ) );
		$this->place();
		$view = $this->view( true );
		$own  = PlainText::of( wc_price( 70 ) );
		self::assertSame( $own, $view['alone']['price'], 'the panel' );
		self::assertSame( $own, $view['bar']['amount'], 'the bar' );
		self::assertSame( $own, $view['summary']['total'], 'the summary' );
		self::assertStringContainsString( $own, $view['status'], 'the status region' );
		self::assertSame( array( $own ), array_column( array_filter( $view['summary']['rows'], static fn( array $row ): bool => 'deck' === $row['key'] ), 'amount' ), 'the summary\'s row' );
		self::assertFalse( $view['summary']['hasSaved'], 'no build discount on a deck bought alone' );
		self::assertSame( 7000, $view['money']['amount'], 'the counting total' );
		$picked = array_values( array_filter( $view['step']['options'], static fn( array $card ): bool => true === $card['checked'] ) );
		self::assertCount( 1, $picked );
		self::assertSame( $own, $picked[0]['price'], 'the picked card' );
		self::assertSame( array( '', false ), array( $picked[0]['delta'], $picked[0]['hasDelta'] ), 'no Included beside a deck bought alone' );
	}

	// The 1.13.0 audit's TST-5: the state route answers the populated panel too, and the store reads it there, so the
	// answer is held to the published schema made strict (`StateSchema`), as `StateRouteCase::answer()` holds the rest.
	// A field of the panel renamed or retyped on the server (a field's value as a number, `complete.from` gone) fails
	// here, where before only the browser specs would notice, by behaviour.
	public function test_the_state_routes_answer_in_the_mode_with_the_panel_shown_is_the_published_schemas(): void {
		$this->place();
		$this->restRoutes( StateRoute::class );
		$request = new WP_REST_Request( 'GET', '/cbuild/v1/kits/' . $this->kit . '/state' );
		$request->set_query_params(
			array(
				'cbuild' => array(
					'deck'          => (string) $this->parts['deck'],
					'step'          => 'deck',
					AloneMode::KEY  => '1',
				),
			)
		);
		$response = self::dispatched( $request );
		self::assertSame( 200, $response->get_status(), (string) wp_json_encode( $response->get_data() ) );
		$body = json_decode( (string) wp_json_encode( rest_get_server()->response_to_data( $response, false ) ), true );
		self::assertIsArray( $body );
		self::assertTrue( $body['view']['alone']['shown'] ?? null, 'the panel, populated' );
		self::assertNotSame( array(), $body['view']['alone']['fields'] ?? array(), 'with its fields' );
		$valid = rest_validate_value_from_schema( $body, self::schema(), 'state' );
		self::assertTrue( $valid, is_wp_error( $valid ) ? $valid->get_error_message() : '' );
	}

	public function test_build_a_complete_with_it_lands_on_trucks_with_the_art_kept_and_back_reaches_the_deck(): void {
		$this->place();
		$url = $this->view( true )['alone']['complete']['url'];
		parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $followed );
		self::assertIsArray( $followed['cbuild'] );
		$shown = $this->service( Builder::class )->show( $this->kit, BuildLink::read( $followed['cbuild'] ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		self::assertSame( 'trucks', $shown['state']->step );
		self::assertFalse( $shown['view']['alone']['on'] );
		self::assertTrue( $shown['view']['bar']['next']['onStep'], 'Next goes on' );
		self::assertNotNull( $this->service( ArtPlacing::class )->placedOn( $shown['state'] ), 'the art kept' );
		$back = $shown['view']['bar']['back']['url'];
		self::assertStringContainsString( 'cbuild%5Bstep%5D=deck', $back );
		self::assertStringNotContainsString( '_alone', $back );
	}

	public function test_opened_any_other_way_nothing_changes(): void {
		$this->place();
		$view = $this->view( false );
		self::assertFalse( $view['alone']['on'] );
		self::assertFalse( $view['alone']['shown'] );
		self::assertSame( '', $view['alone']['action'] );
		self::assertSame( array(), $view['alone']['fields'] );
		self::assertFalse( $view['proof']['shown'], 'the proof is the review\'s' );
		self::assertTrue( $view['bar']['next']['onStep'] );
		self::assertGreaterThan( 1, count( $view['progress'] ) );
		self::assertNotContains( 'cbuild[_alone]', array_column( $view['step']['tail'], 'name' ) );
	}

	public function test_the_cards_in_the_mode_keep_it_and_their_submit_brings_the_picked_decks_artwork_back(): void {
		$link = BuildLink::read(
			array(
				'deck'    => (string) $this->parts['deck'],
				'step'    => 'deck',
				'_choose' => (string) $this->parts['deck'],
				'_alone'  => '1',
			)
		);
		$view = $this->shown( $link );
		self::assertFalse( $view['step']['artwork'], 'the cards' );
		self::assertTrue( $view['bar']['next']['onStep'], 'a submit for the cards without the script' );
		self::assertSame( 'cbuild[_choose]', $view['bar']['next']['name'], 'which asks for no cards' );
		self::assertSame( $view['bar']['next']['name'], $view['step']['stepName'], 'as a pick does' );
		self::assertSame( '', $view['bar']['next']['value'] );
		self::assertSame( 'Add artwork to this board', $view['bar']['next']['text'] );
		self::assertSame( '', $view['bar']['next']['ahead']['text'], 'the store shows nothing ahead of its answer' );
		self::assertContains(
			array(
				'name'  => 'cbuild[_alone]',
				'value' => '1',
			),
			$view['step']['tail']
		);
		self::assertSame( '', $view['bar']['back']['ahead']['url'] );
		self::assertSame( 0, BuildLink::read( array( '_choose' => '' ) )->choose, 'Add artwork to this board sends the cards\' ask empty, last' );
	}

	public function test_the_page_draws_the_panel_with_its_form_and_both_buttons_named(): void {
		$this->place();
		$xpath = $this->page( true );
		$panel = $xpath->query( '//section[contains(@class, "cbuild-alone")]' );
		self::assertNotFalse( $panel );
		self::assertSame( 1, $panel->length );
		$section = $panel->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $section );
		self::assertFalse( $section->hasAttribute( 'hidden' ), 'shown' );
		$heading = $xpath->query( './/h3[@id="cbuild-alone-heading"][@tabindex="-1"][@autofocus]', $section );
		self::assertNotFalse( $heading );
		self::assertSame( 1, $heading->length, 'focus goes to its heading as it appears' );
		$form = $xpath->query( './/form[@method="post"][@action="' . get_permalink( $this->parts['deck'] ) . '"]', $section );
		self::assertNotFalse( $form );
		self::assertSame( 1, $form->length, 'a plain form to the deck\'s page' );
		$fields = array();
		foreach ( $xpath->query( './/input', $form->item( 0 ) ) ?: array() as $input ) {
			if ( $input instanceof \DOMElement && ! $input->hasAttribute( 'disabled' ) && '' !== $input->getAttribute( 'name' ) ) {
				$fields[] = $input->getAttribute( 'name' );
			}
		}
		self::assertSame( array( 'add-to-cart', 'quantity', 'cbuild[alone]', 'cbuild[proof]' ), $fields, 'exactly what the server reads: from 1.16.0 one box (#442, D-4270); soft only where the graphic may print soft' );
		$add = $xpath->query( './/button[@type="submit"]', $form->item( 0 ) );
		self::assertNotFalse( $add );
		self::assertSame( 'Add this deck to cart', trim( (string) $add->item( 0 )?->textContent ) );
		$complete = $xpath->query( './/a[contains(@class, "cbuild-alone__complete")]', $section );
		self::assertNotFalse( $complete );
		self::assertSame( 'Build a complete with it', trim( (string) $complete->item( 0 )?->textContent ) );
		$plain = $this->page( false )->query( '//section[contains(@class, "cbuild-alone")]' );
		self::assertNotFalse( $plain );
		self::assertSame( 0, $plain->length, 'out of the mode no panel, so no second proof or confirmations beside the review\'s' );
	}

	// #373: "Add artwork to this board" opens the deck step with the upload open, in view and focused, with and without
	// the script. The arrival's address has no fragment, so the upload takes the page's autofocus, as the panel's
	// heading does once a graphic is placed (D-3813): one autofocus a page, never both.
	public function test_the_mode_gives_the_upload_the_pages_autofocus_until_a_graphic_is_placed(): void {
		self::assertTrue( $this->view( true )['alone']['upload'], 'the upload, before a graphic is placed' );
		self::assertSame( array( 'cbuild-graphic-file' ), self::autofocused( $this->page( true ) ) );
		self::assertFalse( $this->view( false )['alone']['upload'], 'out of the mode' );
		self::assertSame( array(), self::autofocused( $this->page( false ) ), 'nothing takes focus out of the mode' );
		$this->place();
		self::assertFalse( $this->view( true )['alone']['upload'], 'the panel\'s heading takes it once a graphic is placed' );
		self::assertSame( array( 'cbuild-alone-heading' ), self::autofocused( $this->page( true ) ) );
	}

	public function test_the_cards_in_the_mode_give_the_upload_no_autofocus(): void {
		$link = BuildLink::read(
			array(
				'deck'    => (string) $this->parts['deck'],
				'step'    => 'deck',
				'_choose' => (string) $this->parts['deck'],
				'_alone'  => '1',
			)
		);
		self::assertFalse( $this->shown( $link )['alone']['upload'], 'the cards, where the shopper picks a deck' );
	}

	/**
	 * The IDs of what a page marks autofocus.
	 *
	 * @param \DOMXPath $xpath The page.
	 * @return list<string>
	 */
	private static function autofocused( \DOMXPath $xpath ): array {
		$ids = array();
		foreach ( $xpath->query( '//*[@autofocus]' ) ?: array() as $node ) {
			if ( $node instanceof \DOMElement ) {
				$ids[] = $node->getAttribute( 'id' );
			}
		}
		return $ids;
	}

	/**
	 * The visitor's graphic placed on the kit's deck.
	 */
	private function place(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Placement::read( '0,0,215900,0' ) ?? self::fail( 'reads' ) );
	}

	/**
	 * The builder's view at the deck step with the kit's deck picked.
	 *
	 * @param bool $alone Whether in deck-alone mode.
	 * @return array<string, mixed>
	 */
	private function view( bool $alone ): array {
		return $this->shown( new BuildLink( array( 'deck' => $this->parts['deck'] ), null, 'deck', alone: $alone ) );
	}

	/**
	 * The builder's view at a link.
	 *
	 * @param BuildLink $link The link.
	 * @return array<string, mixed>
	 */
	private function shown( BuildLink $link ): array {
		$shown = $this->service( Builder::class )->show( $this->kit, $link, (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		return $shown['view'];
	}

	/**
	 * The builder's page at the deck step, its markup to query.
	 *
	 * @param bool $alone Whether in deck-alone mode.
	 */
	private function page( bool $alone ): \DOMXPath {
		return $this->drawn( new BuildLink( array( 'deck' => $this->parts['deck'] ), null, 'deck', alone: $alone ) )[1];
	}
}
