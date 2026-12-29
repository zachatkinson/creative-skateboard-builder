<?php
/**
 * The editor on the builder's deck step: where it shows, what it draws, and a placed graphic.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Support\LayerPlace;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;

/**
 * Spec: The editor (A2): the editor shows on the deck step where the kit offers a graphic and the deck takes one, with
 * its rights line, file field and legend; a new width keeps the art's centre and scale and checks again; and a placed
 * graphic is drawn over the picture's deck and the 3D deck's underside (D-2154, D-2155).
 */
final class GraphicEditorTest extends CartTestCase {

	use \CreativeBranding\SkateboardBuilder\Tests\Support\EditsAGraphic;

	public function test_the_editor_shows_on_the_deck_step_where_the_kit_offers_it_and_the_deck_takes_it(): void {
		$editor = $this->editor( $this->parts['deck'] );
		self::assertTrue( $editor['shown'] );
		self::assertSame( $this->kit, $editor['kit'] );
		self::assertSame( $this->parts['deck'], $editor['deck'] );
		self::assertNotFalse( wp_verify_nonce( $editor['nonce'], GraphicAnswers::NONCE ) );
		self::assertFalse( $editor['art']['shown'], 'nothing placed yet' );
		self::assertSame( '', $editor['said'] );
		self::assertFalse( $this->editor( $this->parts['deck'], 'trucks' )['shown'], 'not on another step' );
		self::assertSame( '', $this->editor( $this->parts['deck'], 'trucks' )['nonce'] );
		// Off the deck step it asks the shop nothing, its addresses among them: the state route is held to its queries
		// on every step (D-2160).
		$off    = $this->editor( $this->parts['deck'], 'trucks' );
		self::assertSame( 0, $off['deck'] );
		self::assertSame( array( 'upload' => '', 'place' => '', 'remove' => '', 'token' => GraphicView::TOKEN ), $off['routes'], 'the token is a word, not an address (FRT-311)' );
		self::assertSame( $this->editor( $this->parts['deck'] )['routes']['upload'], rest_url( 'cbuild/v1/graphics' ), 'on the deck step, its addresses' );
		$this->offer( false );
		self::assertFalse( $this->editor( $this->parts['deck'] )['shown'], 'not where the kit\'s switch is off' );
		$this->offer( true );
		$plain = $this->deck( '8.5000' );
		self::assertFalse( $this->editor( $plain )['shown'], 'not on a deck that takes none' );
	}

	// Spec review B1 (SPEC: Rights, before the picker opens; D-2227): one line beside the upload button, read with the
	// file field, says the shopper must own the image or have permission to print it, and that the shop can refuse any.
	public function test_the_rights_line_stands_beside_the_upload_button_and_is_read_with_the_file_field(): void {
		[ $html, $path ] = $this->deckPage();
		$rights = $path->query( '//form[contains(@class, "cbuild-graphic__upload")]/p[@id="cbuild-graphic-rights"]' );
		self::assertNotFalse( $rights );
		self::assertSame( 1, $rights->length );
		self::assertSame( 'Upload only an image you own or have permission to print. The shop can refuse any graphic.', trim( (string) $rights->item( 0 )?->textContent ) );
		// From 1.10.0 the refusal is read with it too, after it, as a file is uploaded once chosen (#315, D-2749).
		// And the lead before both (the 1.10.0 audit's UX-15, D-2921): the picked deck's link moves focus to the field,
		// past the one line that says the types and the limits.
		// From 1.13.0 the least size for a sharp print of the picked deck, drawn by the server for the plain form too
		// (#378, D-3824).
		$field = $path->query( '//input[@id="cbuild-graphic-file"][@aria-describedby="cbuild-graphic-lead cbuild-graphic-rights cbuild-graphic-sharp cbuild-graphic-refused"]' );
		self::assertNotFalse( $field );
		self::assertSame( 1, $field->length, 'read with the file field' );
		$sharp = $path->query( '//p[@id="cbuild-graphic-sharp"]' );
		self::assertNotFalse( $sharp );
		self::assertMatchesRegularExpression( '/^For a sharp print that fills this deck, use an image of at least [\d,]+ by [\d,]+ pixels\.$/', trim( (string) $sharp->item( 0 )?->textContent ) );
		$limits = $path->query( '//p[@id="cbuild-graphic-lead"][contains(@class, "cbuild-graphic__lead")]' );
		self::assertNotFalse( $limits );
		self::assertSame( 1, $limits->length, 'the lead is what the field names' );
		$before = $path->query( '//p[@id="cbuild-graphic-rights"]/following-sibling::input[@id="cbuild-graphic-file"]' );
		self::assertNotFalse( $before );
		self::assertSame( 1, $before->length, 'before the picker' );
		// One rights line: the merge onto 1.9.0 kept A3's own line above the editor beside this one (D-2506).
		$every = $path->query( '//*[contains(concat(" ", normalize-space(@class), " "), " cbuild-graphic__rights ")]' );
		self::assertNotFalse( $every );
		self::assertSame( 1, $every->length, 'one rights line, the form\'s' );
		// Audit #14 (D-2232): the lead and the field name the types the shop takes, rendered by the server, and the
		// legend's lengths are the inch's pattern.
		$lead = $path->query( '//p[contains(@class, "cbuild-graphic__lead")]' );
		self::assertNotFalse( $lead );
		self::assertSame( 'Print your own image on the underside of this deck. Upload a JPEG or PNG of up to 25 MB and 50 megapixels, then place it.', trim( (string) $lead->item( 0 )?->textContent ) );
		$accept = $path->query( '//input[@id="cbuild-graphic-file"][@accept="image/jpeg,image/png"]' );
		self::assertNotFalse( $accept );
		self::assertSame( 1, $accept->length );
		self::assertStringContainsString( 'the bleed, ⅛″ past the cut line', $html );
	}

	// #295 (D-2736): once a deck that takes a graphic is picked, its card links to the upload under the list, and the
	// status says where it is; with no script too. No other card has the link. With the cards asked for (#375): the
	// summary's own line is below.
	public function test_the_picked_deck_that_takes_a_graphic_links_to_its_upload_and_the_status_says_where(): void {
		[ , $path, $link ] = $this->deckPage( true );
		$shown = $path->query( '//p[contains(@class, "cbuild-card__upload-line")][not(@hidden)][not(ancestor::template)]/a[contains(@class, "cbuild-card__upload")][not(@hidden)]' );
		self::assertNotFalse( $shown );
		self::assertSame( 1, $shown->length, 'on the picked card alone' );
		$upload = $shown->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $upload );
		// With the cards asked for, the link goes to the deck step's artwork state, whose stage holds the editor (D-3880):
		// every pick kept, the cards no longer asked for, at the editor.
		$href = $upload->getAttribute( 'href' );
		self::assertSame( 'Upload your graphic', trim( $upload->textContent ) );
		self::assertStringEndsWith( '#cbuild-graphic', $href );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=deck', $href );
		self::assertStringNotContainsString( '_choose', $href );
		$card = $path->query( '//li[not(ancestor::template)][.//p[contains(@class, "cbuild-card__upload-line")][not(@hidden)]]//input[@type="radio"][@checked]' );
		self::assertNotFalse( $card );
		self::assertSame( 1, $card->length, 'the picked card\'s' );
		// On a line of its own: no swap's, which a deck never has (#135), and the room a pick keeps counts swaps alone (D-2812).
		$line = $path->query( '//p[not(ancestor::template)][contains(@class, "cbuild-card__swaps")][.//a[contains(@class, "cbuild-card__upload")]]' );
		self::assertNotFalse( $line );
		self::assertSame( 0, $line->length, 'not in the line of swaps' );
		// The status the store says after the press, from the view (the page's own is empty until then).
		$view = $this->service( Builder::class )->show( $this->kit, $link, (string) get_permalink( $this->kit ) );
		self::assertNotNull( $view );
		self::assertStringEndsWith( ' This deck takes your own graphic: upload it under the list of decks.', (string) $view['view']['status'], 'the status says where' );
	}

	// #375 (D-3804): with the cards not asked for, the picked card is the step's summary: its upload line holds Choose a
	// different deck, a link to the cards with no script, and every other card gives way.
	public function test_the_picked_deck_that_takes_a_graphic_is_the_summary_with_choose_a_different_deck_in_its_line(): void {
		[ , $path ] = $this->deckPage();
		$shown = $path->query( '//p[contains(@class, "cbuild-card__upload-line")][not(@hidden)][not(ancestor::template)]/a[not(@hidden)]' );
		self::assertNotFalse( $shown );
		self::assertSame( 1, $shown->length, 'one link, on the picked card' );
		$choose = $shown->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $choose );
		self::assertSame( 'Choose a different deck', trim( $choose->textContent ) );
		self::assertStringContainsString( 'cbuild%5B_choose%5D=' . $this->parts['deck'], $choose->getAttribute( 'href' ) );
		$cards = $path->query( '//ul[contains(@class, "cbuild-cards")][not(ancestor::template)]/li[not(@hidden)]' );
		self::assertNotFalse( $cards );
		self::assertSame( 1, $cards->length, 'the picked card alone' );
	}

	// CI run 50947182885 (D-4043): a shop has many decks. With 13 more on the step, 8.5 in as the picked one and some that
	// take a graphic too, the picked card is still the summary alone: every other card gives way.
	public function test_the_summary_is_the_picked_card_alone_among_many_decks(): void {
		foreach ( range( 1, 13 ) as $at ) {
			$other = $this->deck( 0 === $at % 2 ? '8.5000' : '8.2500' );
			if ( 0 === $at % 3 ) {
				$this->takes( $other );
			}
		}
		[ , $path ] = $this->deckPage( true );
		$all        = $path->query( '//ul[contains(@class, "cbuild-cards")][not(ancestor::template)]/li[not(@hidden)]' );
		self::assertNotFalse( $all );
		self::assertGreaterThan( 1, $all->length, 'the cards, asked for, are all there' );
		[ , $path ] = $this->deckPage();
		$cards      = $path->query( '//ul[contains(@class, "cbuild-cards")][not(ancestor::template)]/li[not(@hidden)]' );
		self::assertNotFalse( $cards );
		self::assertSame( 1, $cards->length, 'the picked card alone' );
	}

	// #375 (D-3880, Zach's comment of 20 Dec): the editor is drawn once, inside the stage, in the 3D view's or the board's
	// place; the stage says the artwork state with no script, the editor takes focus as the state begins, and the
	// line that keeps a graphic for a deck that takes one stays in the panel with the cards.
	public function test_the_editor_is_drawn_once_in_the_stage_which_holds_it_in_the_artwork_state(): void {
		[ , $path ] = $this->deckPage();
		$stage = $path->query( '//section[contains(concat(" ", normalize-space(@class), " "), " cbuild__stage ")]' );
		self::assertNotFalse( $stage );
		self::assertSame( 1, $stage->length );
		$shown = $stage->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $shown );
		self::assertSame( 'state.view.step.artwork', $shown->getAttribute( 'data-wp-class--cbuild__stage--artwork' ) );
		self::assertSame( 'state.graphicPreview', $shown->getAttribute( 'data-wp-class--cbuild__stage--preview' ) );
		self::assertStringContainsString( 'cbuild__stage--artwork', $shown->getAttribute( 'class' ), 'the artwork state, drawn by the server' );
		$editors = $path->query( '//section[@id="cbuild-graphic"]' );
		self::assertNotFalse( $editors );
		self::assertSame( 1, $editors->length, 'drawn once' );
		$inside = $path->query( '//section[contains(@class, "cbuild__stage")]/section[@id="cbuild-graphic"]' );
		self::assertNotFalse( $inside );
		self::assertSame( 1, $inside->length, 'in the stage, beside the picture' );
		$focused = $path->query( '//section[@id="cbuild-graphic"][@tabindex="-1"][@aria-labelledby="cbuild-graphic-heading"]/h3[@id="cbuild-graphic-heading"][@role="none"]' );
		self::assertNotFalse( $focused );
		self::assertSame( 1, $focused->length, 'a region named by its title, which is no heading before the h1 (D-1290), the region takes focus' );
		$kept = $path->query( '//div[contains(@class, "cbuild__panel")]//p[contains(@class, "cbuild-graphic-kept")]' );
		self::assertNotFalse( $kept );
		self::assertSame( 1, $kept->length, 'the kept line with the cards' );
		[ , $cards ] = $this->deckPage( true );
		$stage = $cards->query( '//section[contains(@class, "cbuild__stage")]' );
		self::assertNotFalse( $stage );
		$shown = $stage->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $shown );
		self::assertStringNotContainsString( 'cbuild__stage--artwork', $shown->getAttribute( 'class' ), 'the cards asked for: the picture holds the stage' );
	}

	// #304: the editor's markup is in the page only for a kit whose Your own graphic switch is on, on any step, with no
	// script too; the page the container builds asks the kit, and one an earlier release's container builds keeps it.
	public function test_the_editors_markup_is_drawn_only_for_a_kit_that_offers_a_graphic(): void {
		$link = BuildLink::read( array( 'deck' => (string) $this->parts['deck'], 'step' => 'deck' ) );
		// A page renders once: each from a new container, as each request builds one.
		$page = fn(): string => ( new \CreativeBranding\SkateboardBuilder\Container() )->get( BuilderPage::class )->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
		$on = $page();
		self::assertStringContainsString( 'id="cbuild-graphic"', $on );
		self::assertStringContainsString( 'id="cbuild-proof-heading"', $on, 'the proof, for a kit that offers a graphic' );
		$this->offer( false );
		$off = $page();
		self::assertStringContainsString( 'cbuild-step', $off, 'the builder is drawn' );
		self::assertStringNotContainsString( 'id="cbuild-graphic"', $off );
		self::assertStringNotContainsString( 'cbuild-graphic-kept', $off );
		self::assertStringNotContainsString( 'cbuild-graphic__upload', $off );
		// The proof's section too, which only a placed graphic shows (the #304 polish, D-2824).
		self::assertStringNotContainsString( 'id="cbuild-proof-heading"', $off );
		self::assertStringContainsString( 'cbuild-review', $off, 'the review is drawn' );
		self::assertStringContainsString( 'id="cbuild-graphic"', ( new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) ) )->render( $this->kit, $link, (string) get_permalink( $this->kit ) ), 'a page built without the answer draws it, as 1.9.0\'s did' );
	}

	// #301: the file field has one label, whose words are the one shown: "Your image" before an upload, "Use another
	// image" after; the other's words are hidden, so they are no part of its name, with no script too.
	public function test_the_file_field_has_one_label_and_one_name_at_a_time(): void {
		[ , $path ] = $this->deckPage();
		$labels = $path->query( '//label[@for="cbuild-graphic-file"]' );
		self::assertNotFalse( $labels );
		self::assertSame( 1, $labels->length, 'one label' );
		$shown = $path->query( '//label[@for="cbuild-graphic-file"]/span[not(@hidden)]' );
		$kept  = $path->query( '//label[@for="cbuild-graphic-file"]/span[@hidden]' );
		self::assertNotFalse( $shown );
		self::assertNotFalse( $kept );
		self::assertSame( array( 'Your image' ), array_map( static fn( \DOMNode $node ): string => trim( (string) $node->textContent ), iterator_to_array( $shown ) ) );
		self::assertSame( array( 'Use another image' ), array_map( static fn( \DOMNode $node ): string => trim( (string) $node->textContent ), iterator_to_array( $kept ) ), 'hidden until a graphic is placed' );
	}

	// D-2511: the legend names the shop's bleed, as the guides draw it and the print file is made with it.
	public function test_the_legend_names_the_shops_bleed(): void {
		self::assertStringContainsString( 'the bleed, ⅛″ past the cut line', $this->editor( $this->parts['deck'] )['bleed'] );
		self::storeSettings( array( 'graphic_print_bleed' => '0.25' ) );
		self::assertStringContainsString( 'the bleed, ¼″ past the cut line', $this->editor( $this->parts['deck'] )['bleed'] );
	}

	// #294's lane audit, 6 (D-2734): where no editor of the site saves any type the shop takes, the page the server
	// draws, which works without the script, offers no upload and says so before it, with the lead that names the types
	// hidden; with an editor back, the upload is offered again.
	public function test_where_no_editor_saves_a_type_the_page_offers_no_upload_and_says_the_deck_keeps_its_own(): void {
		$draw = fn(): \DOMXPath => $this->deckPage()[1];
		add_filter( 'wp_image_editors', '__return_empty_array' );
		try {
			$path = $draw();
		} finally {
			remove_filter( 'wp_image_editors', '__return_empty_array' );
		}
		$closed = $path->query( '//p[contains(@class, "cbuild-graphic__closed")][not(@hidden)]' );
		self::assertNotFalse( $closed );
		self::assertSame( 'This shop can\'t take your own graphic right now. This deck is a blank, so it comes with no graphic.', trim( (string) $closed->item( 0 )?->textContent ) );
		$hidden = $path->query( '//form[contains(@class, "cbuild-graphic__upload")][@hidden] | //p[contains(@class, "cbuild-graphic__lead")][@hidden]' );
		self::assertNotFalse( $hidden );
		self::assertSame( 2, $hidden->length, 'the upload and the lead, hidden' );
		$again = $draw();
		$shown = $again->query( '//form[contains(@class, "cbuild-graphic__upload")][not(@hidden)] | //p[contains(@class, "cbuild-graphic__closed")][@hidden]' );
		self::assertNotFalse( $shown );
		self::assertSame( 2, $shown->length, 'with an editor, the upload offered and the line hidden' );
	}

	public function test_a_placed_graphic_shows_checked_again_and_a_new_width_keeps_its_centre_and_scale(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Placement::read( '1000,-2000,215900,0' ) ?? self::fail( 'reads' ) );
		$art = $this->editor( $this->parts['deck'] )['art'];
		self::assertTrue( $art['shown'] );
		self::assertSame( '1000,-2000,215900,0', $art['at'] );
		self::assertSame( 300, $art['dpi'] );
		self::assertStringNotContainsString( '_wpnonce=', $art['src'], 'no REST nonce in an address (SEC-10, D-2876)' );
		self::assertStringContainsString( 'nonce=' . \CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce::of( self::TOKEN ), $art['src'], 'a signed-in shopper\'s image is read with its own nonce' );
		$narrow = $this->deck( '7.7500' );
		$this->takes( $narrow );
		$moved = $this->editor( $narrow )['art'];
		self::assertSame( '1000,-2000,215900,0', $moved['at'], 'the centre and the printed width are kept' );
		self::assertSame( 300, $moved['dpi'], 'so the resolution holds' );
		self::assertSame( 196850, $moved['guides']['cut']['width'], 'the guides are the new deck\'s' );
		self::assertSame( array( 'nose', 'tail', 'left', 'right' ), $moved['edges'], 'and the safe area is checked again' );
	}

	public function test_a_placed_graphic_is_drawn_over_the_picture_s_deck_and_on_the_3d_deck_s_underside_on_every_step(): void {
		$deck = wc_get_product( $this->parts['deck'] );
		self::assertNotFalse( $deck );
		$deck->update_meta_data( Options::META_LAYER, (string) LayerFiles::attachment( 420, 1626 ) );
		$deck->save();
		$this->three();
		$plain = $this->view( $this->parts['deck'], 'trucks' );
		self::assertNotContains( 'graphic-1', array_column( $plain['picture']['board']['layers'], 'key' ), 'nothing placed, nothing drawn' );
		self::assertSame( array( '' ), array_values( array_unique( array_column( $plain['picture']['board']['layers'], 'inner' ) ) ), 'no layer\'s image has a place of its own' );
		self::assertNull( $plain['scene']['deck']['art'] );
		// On the deck step, where the editor is, the layer waits with no image for the editor's script to fill.
		$waiting = $this->view( $this->parts['deck'], 'deck' );
		$empty   = array_values( array_filter( $waiting['picture']['board']['layers'], static fn( array $layer ): bool => 'graphic-1' === $layer['key'] ) );
		self::assertSame( array( '', 0, 0, '' ), array( $empty[0]['src'] ?? null, $empty[0]['width'] ?? null, $empty[0]['height'] ?? null, $empty[0]['inner'] ?? null ) );
		self::assertNull( $waiting['scene']['deck']['art'], 'and the 3D deck keeps its own underside' );
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Placement::read( '1000,-2000,215900,90' ) ?? self::fail( 'reads' ) );
		$art = $this->editor( $this->parts['deck'] )['art'];
		$cut = $art['guides']['cut'];
		foreach ( array( 'deck', 'trucks', 'review' ) as $step ) {
			$view   = $this->view( $this->parts['deck'], $step );
			$layers = $view['picture']['board']['layers'];
			$keys   = array_column( $layers, 'key' );
			$at     = array_search( 'graphic-1', $keys, true );
			self::assertSame( array_search( 'deck-1', $keys, true ) + 1, $at, "over the deck's layer on the {$step} step" );
			$deck  = $layers[ $at - 1 ];
			$layer = $layers[ $at ];
			self::assertStringContainsString( 'cbuild-board__layer--graphic', $layer['classes'] );
			self::assertStringStartsWith( $deck['style'] . ';--cbuild-mask:url("', $layer['style'], 'in the deck\'s box, cut by its outline' );
			self::assertSame( array( $art['src'], 2550, 9600 ), array( $layer['src'], $layer['width'], $layer['height'] ) );
			self::assertSame( LayerPlace::of( 1000 - 107950 + intdiv( $cut['width'], 2 ), -2000 - intdiv( $art['place']['height'], 2 ) + intdiv( $cut['height'], 2 ), 215900, $art['place']['height'], $cut['width'], $cut['height'] ) . ';rotate:90deg', $layer['inner'], 'placed on the cut line as the server placed it' );
			self::assertSame( $art['src'], $view['scene']['deck']['texture']['bottom'], 'the 3D deck\'s underside' );
			self::assertSame( $art['place'], $view['scene']['deck']['art'] );
		}
		self::assertSame( $art['styles']['deck'], $layer['inner'], 'the editor\'s answer carries the same place' );
	}

	/**
	 * The builder's view of a build with a deck, at a step.
	 *
	 * @param int    $deck The deck picked.
	 * @param string $step The step shown.
	 * @return array<string, mixed>
	 */
	private function view( int $deck, string $step ): array {
		$shown = $this->service( Builder::class )->show( $this->kit, new BuildLink( array( 'deck' => $deck ), null, $step ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		return $shown['view'];
	}

	/**
	 * Turn the kit's 3D view on.
	 */
	private function three(): void {
		$this->setting( 'view_3d', true );
	}

	/**
	 * The builder's page at the deck step with the kit's deck picked, and its markup to query.
	 *
	 * @param bool $cards Whether the page asks for the cards, Choose a different deck (#375): else the deck, which takes a
	 *                    graphic, is the step's summary.
	 * @return array{string, \DOMXPath, BuildLink} The markup, its query and the build's link.
	 */
	private function deckPage( bool $cards = false ): array {
		$link = BuildLink::read( array( 'deck' => (string) $this->parts['deck'], 'step' => 'deck' ) + ( $cards ? array( '_choose' => (string) $this->parts['deck'] ) : array() ) );
		[ $html, $xpath ] = $this->drawn( $link );
		return array( $html, $xpath, $link );
	}
}
