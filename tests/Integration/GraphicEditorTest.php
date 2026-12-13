<?php
/**
 * The editor on the builder's deck step, its plain form, and the cart while a graphic is placed.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\PhpSentFiles;
use CreativeBranding\SkateboardBuilder\Cart\GraphicCartHooks;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderPage;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Front\GraphicForm;
use CreativeBranding\SkateboardBuilder\Front\OverflowedUpload;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\SentFiles;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
use CreativeBranding\SkateboardBuilder\Rest\GraphicAnswers;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\LayerPlace;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\ReceivedFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use DOMDocument;
use DOMElement;
use DomainException;
use DOMXPath;
use CreativeBranding\SkateboardBuilder\Adapter\FolderDiskSpace;
use CreativeBranding\SkateboardBuilder\Service\GraphicUploads;
use CreativeBranding\SkateboardBuilder\Words\EditorWords;
use CreativeBranding\SkateboardBuilder\Words\SpaceWords;

/**
 * Spec: The editor (A2): the editor shows on the deck step where the kit offers a graphic and the deck takes one; a new
 * width keeps the art's centre and scale and checks again; without JavaScript the upload is a plain form and the
 * graphic is placed with Fit to deck; and a build with a graphic placed is held out of the cart, with the reason in
 * words, until the shopper confirms it at the review (D-2154 to D-2156, from 1.10.0 D-2204).
 */
final class GraphicEditorTest extends CartTestCase {

	use PlacesGraphics;

	/** The visitor's session token. */
	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** Their graphic: an 8.5 by 32 in deck's art at 300 DPI. */
	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	public function set_up(): void {
		parent::set_up();
		// The shop's own sizes, not a network's 1,500 KB on the multisite leg (D-2487).
		self::networkTakes();
		// A test's copy of a fixture is never in PHP's record of the request's uploads: it is counted as sent (D-2230).
		$this->container()->set( SentFiles::class, new ReceivedFiles() );
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		wp_set_current_user( 0 );
		WC()->session->set( GraphicKeys::SESSION, self::VISITOR );
		WC()->session->set( GraphicKeys::PLACED, null );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
		$this->graphic( self::TOKEN, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
	}

	public function tear_down(): void {
		$this->container()->set( SentFiles::class, new PhpSentFiles() );
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
		unset( $_GET[ GraphicView::SAID ], $_GET[ GraphicView::WAIT ], $_SERVER['HTTP_SEC_FETCH_SITE'], $_SERVER['HTTP_ORIGIN'], $_SERVER['HTTP_REFERER'] );
		$_POST  = array();
		$_FILES = array();
		parent::tear_down();
	}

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
		self::assertSame( array( 'upload' => '', 'place' => '', 'remove' => '' ), $off['routes'] );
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
		$link = BuildLink::read( array( 'deck' => (string) $this->parts['deck'], 'step' => 'deck' ) );
		$html = ( new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) ) )->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
		$dom  = new \DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $html );
		libxml_clear_errors();
		$path   = new \DOMXPath( $dom );
		$rights = $path->query( '//form[contains(@class, "cbuild-graphic__upload")]/p[@id="cbuild-graphic-rights"]' );
		self::assertNotFalse( $rights );
		self::assertSame( 1, $rights->length );
		self::assertSame( 'Upload only an image you own or have permission to print. The shop can refuse any graphic.', trim( (string) $rights->item( 0 )?->textContent ) );
		// From 1.10.0 the refusal is read with it too, after it, as a file is uploaded once chosen (#315, D-2749).
		// And the lead before both (the 1.10.0 audit's UX-15, D-2921): the picked deck's link moves focus to the field,
		// past the one line that says the types and the limits.
		$field = $path->query( '//input[@id="cbuild-graphic-file"][@aria-describedby="cbuild-graphic-lead cbuild-graphic-rights cbuild-graphic-refused"]' );
		self::assertNotFalse( $field );
		self::assertSame( 1, $field->length, 'read with the file field' );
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
		self::assertSame( 'Print your own image on the underside of this deck. Upload a JPEG or PNG of up to 10 MB and 30 megapixels, then place it.', trim( (string) $lead->item( 0 )?->textContent ) );
		$accept = $path->query( '//input[@id="cbuild-graphic-file"][@accept="image/jpeg,image/png"]' );
		self::assertNotFalse( $accept );
		self::assertSame( 1, $accept->length );
		self::assertStringContainsString( 'the bleed, ⅛″ past the cut line', $html );
	}

	// #295 (D-2736): once a deck that takes a graphic is picked, its card links to the upload under the list, and the
	// status says where it is; with no script too. No other card has the link.
	public function test_the_picked_deck_that_takes_a_graphic_links_to_its_upload_and_the_status_says_where(): void {
		$link = BuildLink::read( array( 'deck' => (string) $this->parts['deck'], 'step' => 'deck' ) );
		$html = ( new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) ) )->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
		$dom  = new \DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $html );
		libxml_clear_errors();
		$path  = new \DOMXPath( $dom );
		$shown = $path->query( '//p[contains(@class, "cbuild-card__upload-line")][not(@hidden)][not(ancestor::template)]/a[contains(@class, "cbuild-card__upload")]' );
		self::assertNotFalse( $shown );
		self::assertSame( 1, $shown->length, 'on the picked card alone' );
		$upload = $shown->item( 0 );
		self::assertInstanceOf( \DOMElement::class, $upload );
		self::assertSame( array( 'Upload your graphic', '#cbuild-graphic' ), array( trim( $upload->textContent ), $upload->getAttribute( 'href' ) ) );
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
		$link = BuildLink::read( array( 'deck' => (string) $this->parts['deck'], 'step' => 'deck' ) );
		$html = ( new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) ) )->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
		$dom  = new \DOMDocument();
		libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8"?>' . $html );
		libxml_clear_errors();
		$path   = new \DOMXPath( $dom );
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
		update_option( 'cbuild_settings', array( 'graphic_print_bleed' => '0.25' ) + (array) get_option( 'cbuild_settings', array() ) );
		self::assertStringContainsString( 'the bleed, ¼″ past the cut line', $this->editor( $this->parts['deck'] )['bleed'] );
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

	public function test_without_the_script_an_upload_is_placed_with_fit_to_deck_and_the_shopper_sent_back(): void {
		$back = home_url( '/build/?cbuild%5Bdeck%5D=' . $this->parts['deck'] );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		self::assertSame( $back . '#cbuild-graphic', $this->sent(), 'back to the build\'s editor, 303 (UX-5, D-2257)' );
		$kept = WC()->session->get( GraphicKeys::PLACED );
		self::assertIsArray( $kept );
		self::assertSame( '0,0,215900,0', $kept[ $this->kit ]['at'] ?? null, 'fitted to the 8.5 by 32 in deck\'s cut line' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'remove' ) );
		self::assertSame( $back . '#cbuild-graphic', $this->sent() );
		self::assertSame( array(), WC()->session->get( GraphicKeys::PLACED ), 'Remove graphic takes it off' );
	}

	public function test_a_refused_plain_upload_comes_back_with_its_code_and_the_editor_says_it(): void {
		$back = home_url( '/build/' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ) );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_missing', $back ) . '#cbuild-graphic', $this->sent() );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), null, 'stale' );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_nonce', $back ) . '#cbuild-graphic', $this->sent(), 'a form whose nonce is stale does nothing, and says to reload (D-2229)' );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
		$_GET[ GraphicView::SAID ] = 'cbuild_graphic_missing';
		self::assertNotSame( '', $this->editor( $this->parts['deck'] )['said'] );
		$_GET[ GraphicView::SAID ] = 'not_a_code';
		self::assertSame( '', $this->editor( $this->parts['deck'] )['said'] );
	}

	// Spec review S5: the plain form goes through the builder's rate limit too; past it the shopper comes back with
	// its code, nothing is done, and the editor says to wait.
	public function test_a_plain_form_past_the_builders_rate_limit_comes_back_saying_so_and_does_nothing(): void {
		update_option( Options::SETTINGS, array( 'rate_limit' => BuildTerms::RATE_MIN ) );
		$address                = $_SERVER['REMOTE_ADDR'] ?? null;
		$_SERVER['REMOTE_ADDR'] = '203.0.113.20';
		$back                   = home_url( '/build/' );
		$this->inOneWindow();
		for ( $sent = 1; $sent <= BuildTerms::RATE_MIN; ++$sent ) {
			$this->send( $back, array( 'cbuild_graphic_ask' => 'remove' ) );
			self::assertSame( $back . '#cbuild-graphic', $this->sent(), 'form ' . $sent );
		}
		// The removes before it found nothing placed and wrote nothing, which the refused upload must leave as it is.
		$placed = WC()->session->get( GraphicKeys::PLACED );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		// The wait the limit gives, carried in the address as the route's 429 carries it (COH-B-7, D-2275).
		$to = $this->sent();
		parse_str( (string) wp_parse_url( $to, PHP_URL_QUERY ), $query );
		$wait = (int) ( $query[ GraphicView::WAIT ] ?? 0 );
		self::assertGreaterThan( 0, $wait );
		self::assertLessThanOrEqual( MINUTE_IN_SECONDS, $wait );
		self::assertSame( add_query_arg( array( GraphicView::SAID => GraphicForm::LIMITED, GraphicView::WAIT => $wait ), $back ) . '#cbuild-graphic', $to );
		self::assertNull( $placed );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ), 'nothing placed' );
		self::assertCount( 1, get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ), 'the set-up graphic alone' );
		$_GET[ GraphicView::SAID ] = GraphicForm::LIMITED;
		$_GET[ GraphicView::WAIT ] = '17';
		self::assertSame( BuildArguments::tooMany( 17 ), $this->editor( $this->parts['deck'] )['said'], 'the wait it was given' );
		$_GET[ GraphicView::WAIT ] = '0';
		self::assertSame( BuildArguments::tooMany( MINUTE_IN_SECONDS ), $this->editor( $this->parts['deck'] )['said'], 'a minute where none is given' );
		$_GET[ GraphicView::WAIT ] = '999999';
		self::assertSame( BuildArguments::tooMany( HOUR_IN_SECONDS ), $this->editor( $this->parts['deck'] )['said'], 'an hour at most, whatever the address says' );
		unset( $_GET[ GraphicView::WAIT ] );
		$_SERVER['REMOTE_ADDR'] = $address;
	}

	// D-2493, D-2547: the plain form comes back with the free space's own code, and the editor says it.
	public function test_a_plain_upload_the_disk_has_no_room_for_comes_back_saying_so_and_keeps_nothing(): void {
		$uploads = $this->service( GraphicUploads::class );
		$back    = home_url( '/build/' );
		try {
			$this->container()->set( GraphicUploads::class, $uploads->withSpace( new FolderDiskSpace( 'strlen' ) ) );
			$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
			$sent = $this->sent();
		} finally {
			$this->container()->set( GraphicUploads::class, $uploads );
		}
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_space', $back ) . '#cbuild-graphic', $sent );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
		self::assertCount( 1, get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ), 'the set-up graphic alone' );
		$_GET[ GraphicView::SAID ] = 'cbuild_graphic_space';
		self::assertSame( SpaceWords::refused(), $this->editor( $this->parts['deck'] )['said'] );
	}

	// #294 (D-2731): without the script too, a site with no editor that saves the type sends the shopper back told the
	// shop can't take the graphic, not to try again later.
	public function test_a_plain_upload_no_editor_can_save_comes_back_saying_the_shop_cant_take_it(): void {
		add_filter( 'wp_image_editors', '__return_empty_array' );
		$back = home_url( '/build/' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_no_editor', $back ) . '#cbuild-graphic', $this->sent() );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
		$_GET[ GraphicView::SAID ] = 'cbuild_graphic_no_editor';
		self::assertSame( EditorWords::refused(), $this->editor( $this->parts['deck'] )['said'] );
	}

	// #294's lane audit, 6 (D-2734): where no editor of the site saves any type the shop takes, the page the server
	// draws, which works without the script, offers no upload and says so before it, with the lead that names the types
	// hidden; with an editor back, the upload is offered again.
	public function test_where_no_editor_saves_a_type_the_page_offers_no_upload_and_says_the_deck_keeps_its_own(): void {
		$link = BuildLink::read( array( 'deck' => (string) $this->parts['deck'], 'step' => 'deck' ) );
		$draw = function () use ( $link ): \DOMXPath {
			$html = ( new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) ) )->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
			$dom  = new \DOMDocument();
			libxml_use_internal_errors( true );
			$dom->loadHTML( '<?xml encoding="utf-8"?>' . $html );
			libxml_clear_errors();
			return new \DOMXPath( $dom );
		};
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

	public function test_a_plain_upload_for_a_kit_whose_switch_is_off_is_refused_and_keeps_nothing(): void {
		$this->offer( false );
		$back = home_url( '/build/' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_off', $back ) . '#cbuild-graphic', $this->sent() );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
		self::assertCount( 1, get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ), 'the set-up graphic alone' );
	}

	// ALL-C-1 (D-2391): a deck that can't take the graphic, one that no longer takes one, or a stale ID the form names,
	// is refused before the file is kept or counted against the hour, and the editor says why, where the shopper was
	// sent back with nothing placed and nothing said.
	public function test_a_plain_upload_for_a_deck_that_cannot_take_it_keeps_and_counts_nothing_and_says_so(): void {
		update_option( Options::SETTINGS, array( 'graphic_hourly' => 1 ) );
		$address                = $_SERVER['REMOTE_ADDR'] ?? null;
		$_SERVER['REMOTE_ADDR'] = '203.0.113.31';
		$back                   = home_url( '/build/' );
		$plain                  = $this->deck( '8.5000' );
		foreach ( array( 'a deck that takes none' => $plain, 'an ID that is no deck' => $this->parts['trucks'] ) as $case => $deck ) {
			$this->send( $back, array( 'cbuild_graphic_ask' => 'upload', 'cbuild_graphic_deck' => (string) $deck ), LayerFiles::draw( 255, 960, false ) );
			self::assertSame( add_query_arg( GraphicView::SAID, GraphicForm::NO_DECK, $back ) . '#' . GraphicForm::AT, $this->sent(), $case );
			self::assertNull( WC()->session->get( GraphicKeys::PLACED ), $case . ': nothing placed' );
			self::assertCount( 1, get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ), $case . ': the set-up graphic alone' );
		}
		$_GET[ GraphicView::SAID ] = GraphicForm::NO_DECK;
		self::assertSame( 'This deck can\'t take your own graphic now. Choose another deck, then upload your image again.', $this->editor( $this->parts['deck'] )['said'] );
		// Neither refusal was counted: the hour's one upload is still the shopper's.
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		self::assertSame( $back . '#' . GraphicForm::AT, $this->sent(), 'the one upload the hour allows is placed' );
		$_SERVER['REMOTE_ADDR'] = $address;
	}

	// Audit #12 (D-2230): the plain form reads only a file PHP received with the request.
	public function test_a_plain_upload_php_did_not_receive_is_refused_as_missing(): void {
		$this->container()->set( SentFiles::class, new PhpSentFiles() );
		$back = home_url( '/build/' );
		$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
		self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_missing', $back ) . '#cbuild-graphic', $this->sent() );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED ) );
	}

	// Audit SEC-1 (D-2270): a visitor's nonce is the same for every visitor, so the form is taken only from the shop's
	// own pages. Another site's form, with a good nonce and the shopper's cookie, keeps nothing and places nothing.
	public function test_a_plain_form_from_another_site_keeps_nothing_whatever_its_nonce(): void {
		$back = home_url( '/build/' );
		$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		$from = array(
			'a cross-site fetch'                   => array( 'HTTP_SEC_FETCH_SITE' => 'cross-site' ),
			'a same-site fetch'                    => array( 'HTTP_SEC_FETCH_SITE' => 'same-site' ),
			'another origin'                       => array( 'HTTP_ORIGIN' => 'https://attacker.example' ),
			'another origin with the shop referer' => array( 'HTTP_ORIGIN' => 'https://attacker.example', 'HTTP_REFERER' => home_url( '/build/' ) ),
			'the shop\'s host on another port'     => array( 'HTTP_ORIGIN' => 'http://' . $host . ':1' ),
			'a null origin from elsewhere'         => array( 'HTTP_ORIGIN' => 'null', 'HTTP_REFERER' => 'https://attacker.example/page' ),
			'nothing to say where'                 => array(),
		);
		foreach ( $from as $case => $headers ) {
			$this->send( $back, array( 'cbuild_graphic_ask' => 'upload' ), LayerFiles::draw( 255, 960, false ) );
			unset( $_SERVER['HTTP_SEC_FETCH_SITE'], $_SERVER['HTTP_ORIGIN'], $_SERVER['HTTP_REFERER'] );
			foreach ( $headers as $name => $value ) {
				$_SERVER[ $name ] = $value;
			}
			self::assertSame( add_query_arg( GraphicView::SAID, GraphicAnswers::STALE, $back ) . '#cbuild-graphic', $this->sent(), $case );
			self::assertNull( WC()->session->get( GraphicKeys::PLACED ), $case . ': nothing placed' );
			self::assertCount( 1, get_posts( array( 'post_type' => GraphicKeys::POST_TYPE, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) ), $case . ': the set-up graphic alone' );
		}
		// The shop's own page, said by its origin or, where a browser sends no origin, its referer, is taken.
		foreach ( array( array( 'HTTP_ORIGIN' => untrailingslashit( home_url( '/' ) ) ), array( 'HTTP_ORIGIN' => 'null', 'HTTP_REFERER' => home_url( '/build/' ) ) ) as $headers ) {
			$this->send( $back, array( 'cbuild_graphic_ask' => 'remove' ) );
			unset( $_SERVER['HTTP_SEC_FETCH_SITE'] );
			foreach ( $headers as $name => $value ) {
				$_SERVER[ $name ] = $value;
			}
			self::assertSame( $back . '#cbuild-graphic', $this->sent() );
		}
	}

	public function test_a_form_sent_elsewhere_is_left_alone(): void {
		$this->send( 'https://elsewhere.example/', array( 'cbuild_graphic_ask' => 'remove' ) );
		self::assertSame( home_url( '/' ) . '#cbuild-graphic', $this->sent(), 'never sent off the site' );
		$_POST = array();
		self::assertNull( $this->redirected(), 'no form, no redirect' );
	}

	// A3 lifts A2's cart hold (D-2156), and the held line goes with it (D-2258, D-2505): with a graphic placed, neither
	// the deck step's editor nor the review says the shop can't take the order.
	public function test_with_a_graphic_placed_no_page_says_the_build_is_held_out_of_the_cart(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		foreach ( array( 'deck', 'review' ) as $step ) {
			$link = BuildLink::read( array_map( 'strval', $this->picks() ) + array( 'step' => $step ) );
			$html = ( new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) ) )->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
			self::assertStringContainsString( 'deck' === $step ? 'cbuild-graphic__rights' : 'cbuild-proof__confirm', $html, "the {$step} step is drawn, with the graphic placed" );
			self::assertStringNotContainsString( 'cbuild-graphic__held', $html, "no held line in the editor on the {$step} step" );
			self::assertStringNotContainsString( 'cbuild-review__held', $html, "no held line at the review on the {$step} step" );
			self::assertStringNotContainsString( "can't take orders for your own graphic", html_entity_decode( $html, ENT_QUOTES ), "the {$step} step" );
		}
	}

	public function test_a_build_with_a_graphic_placed_is_held_out_of_the_cart_in_words_until_it_is_confirmed(): void {
		$this->service( GraphicCartHooks::class )->register();
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$answer = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $this->picks() ),
			)
		);
		self::assertGreaterThanOrEqual( 400, $answer->get_status() );
		self::assertStringContainsString( 'tick both boxes under it', html_entity_decode( (string) wp_json_encode( $answer->get_data() ), ENT_QUOTES ) );
		self::assertSame( array(), self::builds() );
		$this->service( ArtPlacing::class )->remove( $this->kit );
		$added = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $this->picks() ),
			)
		);
		self::assertSame( 201, $added->get_status(), 'with the graphic removed it is added' );
		$this->offer( false );
		self::assertFalse( $this->service( ArtPlacing::class )->holds( $this->kit, $this->picks() ), 'a kit that offers none holds nothing' );
	}

	/**
	 * Each way a placed graphic stops being shown: the cart holds the build only while the editor would show it, with
	 * Remove graphic beside it (audit #3, spec review S1, D-2221).
	 *
	 * @return iterable<string, array{string}>
	 */
	public static function unheld(): iterable {
		yield 'a deck that takes none' => array( 'plain deck' );
		yield 'the graphic deleted by the retention' => array( 'deleted' );
		yield 'a sign-in mid-build' => array( 'signed in' );
	}

	/**
	 * @dataProvider unheld
	 *
	 * @param string $how How the graphic stops being shown.
	 */
	public function test_a_build_whose_editor_shows_no_graphic_is_added( string $how ): void {
		$this->service( GraphicCartHooks::class )->register();
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$picks = $this->picks();
		if ( 'plain deck' === $how ) {
			$picks['deck'] = $this->deck( '8.5000' );
		} elseif ( 'deleted' === $how ) {
			$this->service( GraphicStore::class )->remove( self::TOKEN );
		} else {
			wp_set_current_user( self::factory()->user->create( array( 'user_email' => 'shopper+219@example.com' ) ) );
		}
		self::assertFalse( $this->editor( $picks['deck'] )['art']['shown'], 'the editor shows no graphic' );
		$added = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array( 'picks' => $picks ),
			)
		);
		self::assertSame( 201, $added->get_status(), $how );
	}

	public function test_the_shops_form_is_held_by_the_deck_it_posts(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$hooks = $this->service( GraphicCartHooks::class );
		$_POST = array( 'cbuild' => array( 'picks' => array_map( 'strval', $this->picks() ) ) );
		self::assertFalse( $hooks->validate( true, $this->kit ), 'the deck it posts shows the graphic' );
		$_POST['cbuild']['picks']['deck'] = (string) $this->deck( '8.5000' );
		self::assertTrue( $hooks->validate( true, $this->kit ), 'a deck that takes none' );
		$_POST = array();
		self::assertTrue( $hooks->validate( true, $this->kit ), 'no picks, no deck to hold' );
	}

	// The release audit's COH-9 (D-2288): the Store API's line is read as `LineRoles::build()` reads it, and only where
	// its build is for this kit, as `CartHooks::validate()` checks; else the form is read, as `CartHooks` reads it.
	public function test_the_store_apis_line_holds_the_build_only_where_its_build_is_this_kits(): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$hooks = $this->service( GraphicCartHooks::class );
		$_POST = array();
		$line  = static fn( int $kit, array $picks ): array => array(
			Options::CART_BUILD => ( new \CreativeBranding\SkateboardBuilder\Service\Build( 'b1', $kit, $picks, array_fill_keys( array_keys( $picks ), 1 ), false ) )->toArray(),
		);
		self::assertFalse( $hooks->validate( true, $this->kit, 1, 0, array(), $line( $this->kit, $this->picks() ) ), 'this kit\'s build, its deck showing the graphic' );
		self::assertTrue( $hooks->validate( true, $this->kit, 1, 0, array(), $line( $this->kit + 1000, $this->picks() ) ), 'another kit\'s build is not this one\'s' );
		$_POST = array( 'cbuild' => array( 'picks' => array_map( 'strval', $this->picks() ) ) );
		self::assertFalse( $hooks->validate( true, $this->kit, 1, 0, array(), $line( $this->kit + 1000, $this->picks() ) ), 'and the form is read instead' );
		$_POST = array();
	}

	// Audit #4, spec review S2 (D-2222): the host's limit is the shop's where it is lower, and a file over it is said to
	// be too large, not missing: over upload_max_filesize PHP records UPLOAD_ERR_INI_SIZE, and over post_max_size it
	// empties the request, which the form's marked address still names.
	public function test_a_file_over_the_hosts_limits_is_said_to_be_too_large_in_the_hosts_size(): void {
		$host = static fn(): int => 2097152;
		add_filter( 'upload_size_limit', $host );
		try {
			self::assertSame( 2097152, $this->service( GraphicTerms::class )->limits()->bytes );
			$back = (string) get_permalink( $this->kit );
			$this->send( $back, array( GraphicForm::ASK => 'upload' ) );
			$_FILES = array(
				GraphicForm::FILE => array(
					'name'     => 'deck.png',
					'type'     => '',
					'tmp_name' => '',
					'error'    => UPLOAD_ERR_INI_SIZE,
					'size'     => 0,
				),
			);
			self::assertSame( add_query_arg( GraphicView::SAID, 'cbuild_graphic_bytes', $back ) . '#cbuild-graphic', $this->sent() );

			$_POST                     = array();
			$_FILES                    = array();
			$_GET[ OverflowedUpload::SENT ] = '1';
			$_SERVER['REQUEST_METHOD'] = 'POST';
			$_SERVER['CONTENT_LENGTH'] = '52428800';
			$_SERVER['REQUEST_URI']    = '/kit/?cbuild%5Bdeck%5D=' . $this->parts['deck'] . '&' . OverflowedUpload::SENT . '=1';
			$to                        = $this->sent();
			self::assertStringContainsString( GraphicView::SAID . '=cbuild_graphic_bytes', $to );
			self::assertStringNotContainsString( OverflowedUpload::SENT, $to, 'the mark is not carried back' );
			$_GET[ GraphicView::SAID ] = 'cbuild_graphic_bytes';
			self::assertSame( 'This file is over 2 MB. Save a smaller copy and upload that.', $this->editor( $this->parts['deck'] )['said'], 'in the host\'s size' );

			unset( $_GET[ OverflowedUpload::SENT ] );
			self::assertNull( $this->redirected(), 'an emptied POST to any other address is not the form\'s' );
		} finally {
			remove_filter( 'upload_size_limit', $host );
			unset( $_GET[ OverflowedUpload::SENT ], $_SERVER['CONTENT_LENGTH'] );
			$_SERVER['REQUEST_METHOD'] = 'GET';
		}
	}

	// Zach's answer to the spec review's S6 (7 Dec, D-2150): a saved build keeps the graphic placed on its deck. Opened
	// from My builds, the graphic is back on the deck as saved; once the shop no longer keeps it, the build opens without
	// it and says so, once.
	public function test_a_saved_build_keeps_its_graphic_and_opens_with_it_or_says_it_is_gone(): void {
		$ana   = self::factory()->user->create(
			array(
				'role'       => 'customer',
				'user_email' => 'shopper+1@example.com',
			)
		);
		$token = 'cccccccccccccccccccccccccccccccc';
		wp_set_current_user( $ana );
		$this->graphic( $token, GraphicOwner::signedIn( $ana )->key, 2550, 9600 );
		WC()->session->set( GraphicKeys::PLACED, array( $this->kit => array( 'token' => $token, 'at' => '0,0,150000,0' ) ) );
		$saved = $this->service( SavedBuilds::class )->save( $ana, $this->kit, $this->picks(), true, 'Mine' );
		self::assertSame( SavedBuilds::SAVED, $saved['code'] );
		self::assertEquals( new SavedArt( $token, '0,0,150000,0' ), $this->service( SavedBuilds::class )->find( $ana, $saved['uuid'] )?->art );

		WC()->session->set( GraphicKeys::PLACED, null );
		$link  = BuildLink::read( array_map( 'strval', $this->picks() ) + array( 'step' => 'review', '_saved' => $saved['uuid'] ) );
		$shown = $this->service( Builder::class )->show( $this->kit, $link, (string) get_permalink( $this->kit ) );
		self::assertSame( '', $shown['view']['graphic']['gone'] ?? null );
		self::assertSame( array( 'token' => $token, 'at' => '0,0,150000,0' ), WC()->session->get( GraphicKeys::PLACED )[ $this->kit ] ?? null, 'opened, the graphic is back on the deck' );

		$this->service( GraphicStore::class )->remove( $token );
		$html = ( new BuilderPage( $this->service( Builder::class ), $this->service( Kits::class ), $this->service( Logger::class ) ) )->render( $this->kit, $link, (string) get_permalink( $this->kit ) );
		self::assertStringContainsString( 'The shop no longer keeps the graphic this build was saved with, so it opens without it.', $html );
		// Its link to the deck step leads into a state, as the rail's does: crawlers are asked not to follow it, and the
		// store follows it in place, the page kept (COH-T-8, D-3103).
		$page = new DOMDocument();
		libxml_use_internal_errors( true );
		$page->loadHTML( $html );
		libxml_clear_errors();
		$again = ( new DOMXPath( $page ) )->query( '//p[contains(@class,"cbuild-graphic-gone")]/a' )->item( 0 );
		self::assertInstanceOf( DOMElement::class, $again );
		self::assertStringContainsString( 'cbuild', rawurldecode( $again->getAttribute( 'href' ) ), 'a link into the deck step\'s state' );
		self::assertSame( 'nofollow', $again->getAttribute( 'rel' ), 'crawlers are asked not to follow it (spec: SEO and sharing)' );
		self::assertSame( 'actions.follow', $again->getAttribute( 'data-wp-on--click' ), 'the store follows it in place' );
		self::assertNull( WC()->session->get( GraphicKeys::PLACED )[ $this->kit ] ?? null, 'and nothing is placed' );
		self::assertSame( '', $this->editor( $this->parts['deck'] )['gone'], 'said once: the next view says nothing' );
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
		$kit = wc_get_product( $this->kit );
		self::assertNotFalse( $kit );
		$settings            = json_decode( (string) $kit->get_meta( Options::META_KIT_SETTINGS ), true );
		$settings            = is_array( $settings ) ? $settings : array( 'schema_version' => 1 );
		$settings['view_3d'] = true;
		$kit->update_meta_data( Options::META_KIT_SETTINGS, (string) wp_json_encode( $settings ) );
		$kit->save();
	}

	/**
	 * The editor's part of the view, for a build with a deck at a step.
	 *
	 * @param int    $deck The deck picked.
	 * @param string $step The step shown.
	 * @return array<string, mixed>
	 */
	private function editor( int $deck, string $step = 'deck' ): array {
		$shown = $this->service( Builder::class )->show( $this->kit, new BuildLink( array( 'deck' => $deck ), null, $step ), (string) get_permalink( $this->kit ) );
		self::assertNotNull( $shown );
		self::assertIsArray( $shown['view']['graphic'] ?? null );
		return $shown['view']['graphic'];
	}

	/**
	 * Send the plain form.
	 *
	 * @param string                $back   Where it comes back to.
	 * @param array<string, string> $fields Its other fields.
	 * @param string|null           $file   The file sent, or null for none.
	 * @param string|null           $nonce  The nonce, or null for a good one.
	 */
	private function send( string $back, array $fields, ?string $file = null, ?string $nonce = null ): void {
		$_POST  = $fields + array(
			'cbuild_graphic_back' => $back,
			'cbuild_graphic_kit'  => (string) $this->kit,
			'cbuild_graphic_deck' => (string) $this->parts['deck'],
			'_wpnonce'            => $nonce ?? wp_create_nonce( GraphicAnswers::NONCE ),
		);
		// Sent from the shop's own page, as a browser says (D-2270).
		$_SERVER['HTTP_SEC_FETCH_SITE'] = 'same-origin';
		$_FILES = null === $file ? array() : array(
			GraphicForm::FILE => array(
				'name'     => 'deck.png',
				'type'     => 'image/png',
				'tmp_name' => $file,
				'error'    => UPLOAD_ERR_OK,
				'size'     => (int) filesize( $file ),
			),
		);
	}

	/**
	 * Where the form sent the shopper.
	 */
	private function sent(): string {
		$to = $this->redirected();
		self::assertNotNull( $to );
		return $to;
	}

	/**
	 * Where the form's answer redirects, caught before it exits; null where it does not.
	 */
	private function redirected(): ?string {
		$catch = static function ( string $location, int $status ): never {
			throw new DomainException( $status . ' ' . $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- caught by the test.
		};
		add_filter( 'wp_redirect', $catch, 10, 2 );
		try {
			$this->service( GraphicForm::class )->answer();
		} catch ( DomainException $redirect ) {
			[ $status, $location ] = explode( ' ', $redirect->getMessage(), 2 );
			self::assertSame( '303', $status );
			return $location;
		} finally {
			remove_filter( 'wp_redirect', $catch, 10 );
		}
		return null;
	}
}
