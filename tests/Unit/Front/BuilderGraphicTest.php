<?php
/**
 * The builder's view of the shopper's own graphic: the editor on the deck step, and the placed graphic over the
 * picture's deck and on the 3D deck's underside on every step.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\UploadRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Renditions;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ArtView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicView;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\ProofView;
use CreativeBranding\SkateboardBuilder\Front\GraphicFormAnswer;
use CreativeBranding\SkateboardBuilder\Front\SceneView;
use CreativeBranding\SkateboardBuilder\Port\CartArts;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
use CreativeBranding\SkateboardBuilder\Words\TakeOverWords;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\PlaceableGraphic;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Support\LayerPlace;
use CreativeBranding\SkateboardBuilder\Support\ThemeClasses;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeComposedLayers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPrintTerms;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPlacedArts;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Your own graphic, The editor (A2) and Where it shows (D-2154, D-2160, D-2162).
 */
final class BuilderGraphicTest extends TestCase {

	private const KIT = 7;

	private const BASE = 'https://shop.test/build/';

	private const TOKEN = 'abcdefabcdefabcdefabcdefabcdef12';

	private InMemoryKits $kits;

	/**
	 * The shop's printing settings, where a test gives them (D-2511).
	 *
	 * @var InMemoryPrintTerms|null
	 */
	private ?InMemoryPrintTerms $printing = null;

	private InMemoryLayerImages $layers;

	private InMemoryLayerRenditions $renditions;

	private InMemoryGraphics $graphics;

	/**
	 * What the session keeps placed, by kit.
	 */
	private InMemoryPlacedArts $placed;

	protected function setUp(): void {
		$this->kits               = new InMemoryKits();
		$this->layers             = new InMemoryLayerImages();
		$this->renditions         = new InMemoryLayerRenditions();
		$this->graphics           = new InMemoryGraphics();
		$this->placed             = new InMemoryPlacedArts();
		$this->graphics->offering = array( self::KIT );
		$this->graphics->takers   = array( 101 );
		$this->kits->add( self::KIT, KitDocuments::kit( settings: array( 'schema_version' => 1, 'view_3d' => true ) ), Shop::parts() );
		// The 8.0 in deck, drawn by its layer image.
		$this->layers->attachments = array( 101 => 11 );
		$this->layers->images      = array( 11 => new ImageFacts( 'image/png', 420, 1626, true ) );
		$this->renditions->make( 11, Renditions::drawn( SlotKey::DECK, Shop::parts()[ SlotKey::DECK ][0]->specs, 420, 1626 ) );
		$this->graphics->add( KeptGraphics::png( self::TOKEN, GraphicOwner::signedIn( 1 )->key, 2400, 9600, 5 ) );
	}

	// The 1.9.0 audit's D-6 (D-2267): a deck that takes no graphic hides the editor, and says the graphic is kept for a
	// deck that takes one, on the deck step alone.
	public function test_a_deck_that_takes_no_graphic_says_the_graphic_is_kept_for_one_that_does(): void {
		self::assertSame( '', $this->view( SlotKey::DECK, true, 102 )['graphic']['kept'], 'nothing placed, nothing kept' );
		$this->placed->kept[ self::KIT ] = array(
			'token' => self::TOKEN,
			'at'    => '0,0,203200,0',
		);
		$other = $this->view( SlotKey::DECK, true, 102 )['graphic'];
		self::assertFalse( $other['shown'] );
		self::assertSame( GraphicWords::kept(), $other['kept'] );
		self::assertSame( '', $this->view( SlotKey::DECK )['graphic']['kept'], 'on a deck that takes it, the editor shows it' );
		self::assertSame( '', $this->view( SlotKey::TRUCKS, true, 102 )['graphic']['kept'], 'the deck step\'s alone' );
		self::assertSame( '', $this->view( SlotKey::DECK, false, 102 )['graphic']['kept'], 'a kit that offers none keeps none' );
	}

	// #375 (D-3804): a picked deck that takes the graphic is a summary while the editor shows; Choose a different deck
	// asks for the cards.
	public function test_a_picked_deck_that_takes_the_graphic_puts_the_cards_away_until_the_shopper_chooses_again(): void {
		self::assertTrue( $this->view( SlotKey::DECK )['step']['artwork'] );
		self::assertFalse( $this->view( SlotKey::DECK, true, 102 )['step']['artwork'], 'a deck that takes none' );
		self::assertFalse( $this->view( SlotKey::DECK, false )['step']['artwork'], 'a kit that offers none' );
		$shown = $this->builder()->show( self::KIT, new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK, choose: 101 ), self::BASE );
		self::assertNotNull( $shown );
		self::assertFalse( $shown['view']['step']['artwork'], 'the cards, asked for' );
	}

	// The 1.9.0 audit's D-16 (D-2267): on the deck step, a card whose deck takes the shopper's graphic says so.
	public function test_a_deck_card_says_it_takes_your_own_graphic_where_the_kit_offers_one(): void {
		$cards = array_column( $this->view( SlotKey::DECK, true, 102 )['step']['options'], 'graphic', 'id' );
		self::assertSame( array( 101 => GraphicWords::takes(), 102 => '', 103 => '' ), $cards );
		// One batch of the step's decks, not a question for each card (D-2451); none where the kit offers no graphic.
		self::assertSame( array( array( 101, 102, 103 ) ), $this->graphics->decksAsked );
		$this->graphics->decksAsked = array();
		self::assertSame( array( '' ), array_values( array_unique( array_column( $this->view( SlotKey::DECK, false, 102 )['step']['options'], 'graphic' ) ) ), 'a kit that offers none says none' );
		self::assertSame( array(), $this->graphics->decksAsked, 'a kit that offers none reads no deck' );
		$trucks       = array_column( $this->view( SlotKey::TRUCKS )['step']['options'], 'id' );
		$this->graphics->takers = array_merge( array( 101 ), array_map( 'intval', $trucks ) );
		self::assertSame( array( '' ), array_values( array_unique( array_column( $this->view( SlotKey::TRUCKS )['step']['options'], 'graphic' ) ) ), 'the deck step\'s cards alone' );
	}

	// #320 (D-3100): the press of a deck whose answer shows the editor keeps the editor's room with its words, so the
	// lead is on the deck step before a deck that takes one is picked; off the deck step nothing of the editor is built.
	public function test_the_lead_is_on_the_deck_step_before_the_editor_shows_and_not_off_it(): void {
		$lead  = $this->view( SlotKey::DECK )['graphic']['lead'];
		$other = $this->view( SlotKey::DECK, true, 102 )['graphic'];
		self::assertFalse( $other['shown'], 'a deck that takes none' );
		self::assertNotSame( '', $lead );
		self::assertSame( $lead, $other['lead'], 'the same words the editor shows' );
		self::assertSame( array( '', '', '' ), array( $other['accept'], $other['failed'], $other['said'] ), 'nothing else of the editor\'s' );
		self::assertSame( '', $this->view( SlotKey::TRUCKS )['graphic']['lead'], 'off the deck step' );
	}

	// #378 (D-3824): before the upload, the least size for a sharp print that fills the picked deck, at 200 DPI, each
	// side rounded up to 50 pixels; the step's largest deck's where the editor is not shown yet; nothing off the step.
	public function test_the_least_size_for_a_sharp_print_is_the_picked_decks_at_200_dpi_rounded_up_to_50(): void {
		self::assertSame( 'For a sharp print that fills this deck, use an image of at least 1,600 by 6,400 pixels.', $this->view( SlotKey::DECK )['graphic']['sharp'], 'the 8.0 in deck, 32 in long: 200 DPI whole' );
		self::assertSame( 'For a sharp print that fills this deck, use an image of at least 1,700 by 6,400 pixels.', $this->view( SlotKey::DECK, true, 102 )['graphic']['sharp'], 'not shown yet: the step\'s largest deck, the 8.5 in, for the room a deck\'s press holds' );
		$this->graphics->takers = array( 101, 102 );
		self::assertSame( 'For a sharp print that fills this deck, use an image of at least 1,650 by 6,400 pixels.', $this->view( SlotKey::DECK, true, 102 )['graphic']['sharp'], 'the 8.25 in deck: 1,650 at 200 DPI, the issue\'s own figure' );
		// A deck 8.1 in by 31.9 in: 1,620 and 6,380 at 200 DPI, each rounded up, not to the nearest.
		$parts                    = Shop::parts();
		$parts[ SlotKey::DECK ][] = Shop::priced( Parts::of( array( 'deck_width' => '8.1', 'deck_length' => '31.9', 'hole_pattern' => 'new_school', 'set_size' => 1 ), 104 ), 6000 );
		$this->kits->add( self::KIT, KitDocuments::kit( settings: array( 'schema_version' => 1, 'view_3d' => true ) ), $parts );
		$this->graphics->takers = array( 104 );
		self::assertSame( 'For a sharp print that fills this deck, use an image of at least 1,650 by 6,400 pixels.', $this->view( SlotKey::DECK, true, 104 )['graphic']['sharp'] );
		self::assertSame( '', $this->view( SlotKey::TRUCKS )['graphic']['sharp'], 'off the deck step' );
	}

	// #378 (D-3824): a step whose decks list no width has no size to name.
	public function test_no_size_is_named_where_no_deck_has_a_width_to_measure(): void {
		$parts                  = Shop::parts();
		$parts[ SlotKey::DECK ] = array( Shop::priced( Parts::of( array( 'deck_length' => '32', 'hole_pattern' => 'new_school', 'set_size' => 1 ), 105 ), 6000 ) );
		$this->kits->add( self::KIT, KitDocuments::kit( settings: array( 'schema_version' => 1, 'view_3d' => true ) ), $parts );
		$graphic = $this->view( SlotKey::DECK, true, 105 )['graphic'];
		self::assertFalse( $graphic['shown'] );
		self::assertSame( '', $graphic['sharp'] );
	}

	public function test_off_the_deck_step_with_nothing_placed_there_is_no_editor_and_no_graphic(): void {
		$view = $this->view( SlotKey::TRUCKS );
		self::assertFalse( $view['graphic']['shown'] );
		self::assertSame( array( 0, '' ), array( $view['graphic']['deck'], $view['graphic']['nonce'] ) );
		self::assertSame(
			array(
				'url'  => '',
				'text' => '',
			),
			$view['graphic']['again'],
			'no link to say, until a saved build opens without its graphic (D-2268)'
		);
		self::assertSame(
			array(
				'upload' => '',
				'place'  => '',
				'remove' => '',
				'token'  => 'TOKEN',
			),
			$view['graphic']['routes']
		);
		self::assertSame( array( 'deck-1' ), array_column( $view['picture']['board']['layers'], 'key' ) );
		self::assertSame( array( '' ), array_column( $view['picture']['board']['layers'], 'inner' ), 'no layer\'s image has a place of its own' );
		self::assertNull( $view['scene']['deck']['art'] );
	}

	public function test_on_the_deck_step_the_editor_has_its_routes_and_the_layer_waits_with_no_image(): void {
		$view = $this->view( SlotKey::DECK );
		self::assertTrue( $view['graphic']['shown'] );
		self::assertSame( 101, $view['graphic']['deck'] );
		self::assertSame(
			array(
				'upload' => 'https://shop.test/wp-json/cbuild/v1/graphics',
				'place'  => 'https://shop.test/wp-json/cbuild/v1/graphics/TOKEN/placement',
				'remove' => 'https://shop.test/wp-json/cbuild/v1/graphics/placement',
				'token'  => 'TOKEN',
			),
			$view['graphic']['routes']
		);
		self::assertSame( ArtView::none(), $view['graphic']['art'] );
		self::assertSame( '', ArtView::none()['styles']['deck'] );
		self::assertSame( array( 'frame', 'outside', 'bleed', 'art', 'cut', 'safe', 'deck', 'shape', 'holes' ), array_keys( ArtView::none()['styles'] ), 'the same paths as a placed graphic\'s, for the template' );
		$layers = $view['picture']['board']['layers'];
		self::assertSame( array( 'deck-1', 'graphic-1' ), array_column( $layers, 'key' ) );
		self::assertSame( array( '', 0, 0, '' ), array( $layers[1]['src'], $layers[1]['width'], $layers[1]['height'], $layers[1]['inner'] ) );
		self::assertNull( $view['scene']['deck']['art'], 'the 3D deck keeps its own underside' );
		self::assertArrayNotHasKey( 'held', $view['graphic'], 'the cart hold is lifted, and its line with it (D-2505)' );
		// The 1.9.0 audit's UX-11 (D-2265): the description says the graphic once one is placed; until then the
		// editor's script is given the words to say it with.
		self::assertSame( $this->view( SlotKey::DECK, false )['picture']['description'], $view['picture']['description'] );
		self::assertSame( GraphicWords::described( $view['picture']['description'] ), $view['picture']['graphic'] );
		self::assertNotNull( $view['scene']['deck']['texture']['bottom'] );
		self::assertSame( $this->view( SlotKey::DECK, false )['scene']['deck']['texture'], $view['scene']['deck']['texture'], 'the deck\'s own underside, with nothing placed' );
		self::assertSame( $this->view( SlotKey::DECK, false )['picture']['board']['layers'], array( $layers[0] ), 'no layer where the kit offers none' );
	}

	// PERF-5 (D-2292): the deck step's editor names bytes and types, never the pixels GD's memory has room for, so it
	// doesn't work the room out; only the memory refusal said after a plain form does, which names the size.
	public function test_the_editors_words_work_out_no_memory_room_but_a_memory_refusal_does(): void {
		$this->graphics->room = 2500000;
		$view                 = $this->view( SlotKey::DECK );
		self::assertTrue( $view['graphic']['shown'] );
		self::assertSame( 0, $this->graphics->roomReads, 'the memory\'s room is not worked out for the editor' );
		$_GET[ GraphicView::SAID ] = UploadRefusal::Memory->value;
		try {
			$view = $this->view( SlotKey::DECK );
		} finally {
			unset( $_GET[ GraphicView::SAID ] );
		}
		self::assertSame( 1, $this->graphics->roomReads );
		self::assertStringContainsString( '2.5 megapixels', $view['graphic']['said'] );
	}

	// The 1.11.0 release audit's P-5 (D-3556): a plain form that failed comes back with the routes' code, and the editor
	// says the routes' words.
	public function test_a_plain_form_that_failed_is_said_in_the_routes_words(): void {
		$_GET[ GraphicView::SAID ] = GraphicFormAnswer::UNAVAILABLE;
		try {
			$view = $this->view( SlotKey::DECK );
		} finally {
			unset( $_GET[ GraphicView::SAID ] );
		}
		self::assertSame( 'The builder could not answer just now. Try again in a moment.', $view['graphic']['said'] );
	}

	// D-2511: the legend names the shop's bleed, and the guides draw it, on the deck step; off it, the legend is empty.
	public function test_the_legend_and_the_guides_take_the_shops_bleed(): void {
		$this->placed->kept[ self::KIT ] = array(
			'token' => self::TOKEN,
			'at'    => '0,0,203200,0',
		);
		self::assertStringContainsString( 'the bleed, ⅛″ past', $this->view( SlotKey::DECK )['graphic']['bleed'], 'without the settings, 1/8 in' );
		$this->printing           = new InMemoryPrintTerms();
		$this->printing->settings = array( 'graphic_print_bleed' => '0.25' );
		$graphic                  = $this->view( SlotKey::DECK )['graphic'];
		self::assertStringContainsString( 'the bleed, ¼″ past', $graphic['bleed'] );
		self::assertSame( $graphic['art']['guides']['cut']['width'] + 12700, $graphic['art']['guides']['bleed']['width'] );
		self::assertSame( '', $this->view( SlotKey::TRUCKS )['graphic']['bleed'], 'off the deck step, no legend' );
	}

	// #442 (D-4272): the editor's deck is the proof on the deck-alone screen, so its art shows the wood through white
	// where the shop leaves white unprinted, the default; not where white prints, without the settings, or off the step.
	public function test_the_editors_deck_shows_the_wood_where_the_shop_leaves_white_unprinted(): void {
		$this->placed->kept[ self::KIT ] = array(
			'token' => self::TOKEN,
			'at'    => '0,0,203200,0',
		);
		self::assertFalse( $this->view( SlotKey::DECK )['graphic']['wood'], 'without the settings, no wood' );
		$this->printing = new InMemoryPrintTerms();
		self::assertTrue( $this->view( SlotKey::DECK )['graphic']['wood'], 'the shop default leaves white unprinted' );
		self::assertFalse( $this->view( SlotKey::TRUCKS )['graphic']['wood'], 'off the deck step, no editor' );
		$this->printing->settings = array( 'graphic_white' => 'white' );
		self::assertFalse( $this->view( SlotKey::DECK )['graphic']['wood'], 'where white prints' );
	}

	// #442 (D-4272, D-4273): the review's proof links back to the deck step, Change artwork, and the board opens on its
	// top there, where the proof shows the graphic; on the deck step there is no proof, no link, and the board is as it was.
	public function test_the_reviews_proof_links_to_the_editor_and_the_board_opens_on_its_top(): void {
		$this->placed->kept[ self::KIT ] = array(
			'token' => self::TOKEN,
			'at'    => '0,0,203200,0',
		);
		$this->printing = new InMemoryPrintTerms();
		$link           = new BuildLink( array( SlotKey::DECK => 101 ) + Shop::COMPLETE, null, State::REVIEW );
		$review         = $this->builder( true, true )->show( self::KIT, $link, self::BASE );
		self::assertNotNull( $review );
		self::assertTrue( $review['view']['proof']['shown'] );
		self::assertSame( self::BASE . '?cbuild%5Bdeck%5D=101&cbuild%5Btrucks%5D=149&cbuild%5Bwheels%5D=302&cbuild%5Bbearings%5D=501&cbuild%5Bhardware%5D=601&cbuild%5Bgrip%5D=701&cbuild%5Bstep%5D=deck', $review['view']['proof']['change'], 'the deck step, the build kept' );
		self::assertSame( $review['view']['picture']['turnable'], $review['view']['picture']['turned'], 'on its top where it turns' );
		self::assertTrue( $review['view']['picture']['turnable'], 'this board turns' );
		$deck = $this->builder( true, true )->show( self::KIT, $link->at( SlotKey::DECK ), self::BASE );
		self::assertNotNull( $deck );
		self::assertFalse( $deck['view']['proof']['shown'] );
		self::assertSame( '', $deck['view']['proof']['change'] );
		self::assertFalse( $deck['view']['picture']['turned'] );
	}

	// The 1.14.0 whole read's SRV-86: the cart is asked through the builder's own closure, none says no takeover, and
	// withAlone() leaves the builder it was asked on as it was.
	public function test_the_review_says_a_takeover_only_where_the_builder_is_given_the_carts_answer(): void {
		$this->placed->kept[ self::KIT ] = array(
			'token' => self::TOKEN,
			'at'    => '1000,-2000,203200,90',
		);
		$asked   = array();
		$builder = $this->builder();
		$alone   = $builder->withAlone(
			static function ( string $token ) use ( &$asked ): bool {
				$asked[] = $token;
				return true;
			}
		);
		$link    = new BuildLink( array( SlotKey::DECK => 101 ) + Shop::COMPLETE, null, State::REVIEW );
		$told    = $alone->show( self::KIT, $link, self::BASE );
		$plain   = $builder->show( self::KIT, $link, self::BASE );
		self::assertNotNull( $told );
		self::assertNotNull( $plain );
		self::assertSame( array( self::TOKEN ), $asked );
		self::assertStringContainsString( TakeOverWords::notice(), (string) ( $told['view']['review']['added'] ?? '' ) );
		self::assertStringNotContainsString( TakeOverWords::notice(), (string) ( $plain['view']['review']['added'] ?? '' ), 'none given, none said' );
	}

	public function test_a_placed_graphic_is_drawn_over_the_deck_and_on_the_3d_underside_on_every_step(): void {
		$this->placed->kept[ self::KIT ] = array(
			'token' => self::TOKEN,
			'at'    => '1000,-2000,203200,90',
		);
		$art                     = $this->view( SlotKey::DECK )['graphic']['art'];
		self::assertTrue( $art['shown'] );
		self::assertSame( '1000,-2000,203200,90', $art['at'] );
		// PERF-3 (D-2297): the builder shows the display copy, the layer, the 3D underside and the editor alike.
		self::assertSame( 'https://shop.test/wp-json/cbuild/v1/graphics/' . self::TOKEN . '?size=view&nonce=nonce-cbuild_graphic_read_' . self::TOKEN, $art['src'] );
		$cut    = $art['guides']['cut'];
		$height = $art['place']['height'];
		self::assertSame( 812800, $height, 'a 1 by 4 image at 8 in' );
		$inner = LayerPlace::of( 1000 - 101600 + intdiv( $cut['width'], 2 ), -2000 - intdiv( $height, 2 ) + intdiv( $cut['height'], 2 ), 203200, $height, $cut['width'], $cut['height'] ) . ';rotate:90deg';
		self::assertSame( $inner, $art['styles']['deck'] );
		self::assertSame( array_keys( ArtView::none()['styles'] ), array_keys( $art['styles'] ) );
		foreach ( array( SlotKey::DECK, SlotKey::TRUCKS ) as $step ) {
			$view   = $this->view( $step );
			$layers = $view['picture']['board']['layers'];
			self::assertSame( array( 'deck-1', 'graphic-1' ), array_column( $layers, 'key' ), "over the deck on the {$step} step" );
			self::assertSame( 'cbuild-board__layer cbuild-board__layer--graphic', $layers[1]['classes'] );
			self::assertMatchesRegularExpression( '#^' . preg_quote( $layers[0]['style'], '#' ) . ';--cbuild-mask:url\("[^"]+\.webp"\)$#', $layers[1]['style'], 'the deck\'s box, cut by its outline' );
			self::assertSame( array( $art['src'], 2400, 9600, '', array(), 'auto', $inner ), array( $layers[1]['src'], $layers[1]['width'], $layers[1]['height'], $layers[1]['sizes'], $layers[1]['sources'], $layers[1]['priority'], $layers[1]['inner'] ) );
			self::assertSame( $art['src'], $view['scene']['deck']['texture']['bottom'] );
			self::assertSame( $art['place'], $view['scene']['deck']['art'] );
			self::assertArrayHasKey( 'top', $view['scene']['deck']['texture'], 'the top kept' );
		}
		self::assertFalse( $this->view( SlotKey::TRUCKS )['graphic']['art']['shown'], 'the editor is the deck step\'s alone' );
		// The 1.9.0 audit's UX-7 (D-2258) said on every step that the build waited out of the cart; A3 lifts the hold,
		// and the line goes with it (D-2505).
		foreach ( array( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::GRIP ) as $step ) {
			self::assertArrayNotHasKey( 'held', $this->view( $step )['graphic'], "nothing held on the {$step} step" );
			$picture = $this->view( $step )['picture'];
			self::assertStringEndsWith( ' Your own graphic is on the deck.', $picture['description'], "the description says it on the {$step} step (UX-11, D-2265)" );
		}
	}

	// #288: the review's deck line showed the deck's own picture while the review's large picture showed the graphic.
	// Its thumbnail is the placed graphic's display copy (D-2297), as the picture's layer is; nothing placed, the deck's.
	public function test_the_reviews_deck_line_shows_the_placed_graphic_not_the_decks_own_picture(): void {
		$plain = self::row( $this->view( BuildLink::REVIEW ), SlotKey::DECK );
		self::assertTrue( $plain['hasImage'] );
		self::assertStringNotContainsString( '/graphics/', $plain['src'], 'nothing placed, the deck\'s own' );
		$this->placed->kept[ self::KIT ] = array(
			'token' => self::TOKEN,
			'at'    => '1000,-2000,203200,90',
		);
		$view = $this->view( BuildLink::REVIEW );
		$deck = self::row( $view, SlotKey::DECK );
		self::assertSame(
			array( true, 'https://shop.test/wp-json/cbuild/v1/graphics/' . self::TOKEN . '?size=view&nonce=nonce-cbuild_graphic_read_' . self::TOKEN, '', '', 2400, 9600 ),
			array( $deck['hasImage'], $deck['src'], $deck['srcset'], $deck['sizes'], $deck['width'], $deck['height'] )
		);
		self::assertStringContainsString( ThemeClasses::CLASS_REVIEW_PHOTO, $deck['photoClasses'] );
		self::assertStringNotContainsString( ThemeClasses::CLASS_REVIEW_DRAWN, $deck['photoClasses'], 'the graphic, not a layer drawn small' );
	}

	public function test_a_deck_with_no_layer_image_shows_the_placed_graphic_in_its_photo_s_place(): void {
		$this->layers->attachments = array();
		$waiting                   = $this->view( SlotKey::DECK );
		self::assertTrue( $waiting['picture']['hero'], 'the deck\'s photo stands in for the board' );
		self::assertSame(
			array(
				'src'   => '',
				'shape' => '',
				'inner' => '',
			),
			$waiting['picture']['items'][0]['art'],
			'on the deck step the graphic waits with no image, for the editor\'s script to fill'
		);
		self::assertArrayNotHasKey( 'art', $this->view( SlotKey::TRUCKS )['picture']['items'][0], 'nothing placed, nothing over the photo' );
		$this->placed->kept[ self::KIT ] = array(
			'token' => self::TOKEN,
			'at'    => '1000,-2000,203200,90',
		);
		$art                     = $this->view( SlotKey::DECK )['graphic']['art'];
		foreach ( array( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::GRIP ) as $step ) {
			$view = $this->view( $step );
			self::assertSame(
				array(
					'src'   => $art['src'],
					'shape' => $art['styles']['shape'],
					'inner' => $art['styles']['deck'],
				),
				$view['picture']['items'][0]['art'],
				"the graphic in the deck photo's place on the {$step} step"
			);
		}
		// The frame as tall as the editor's room, as wide as its ratio gives (D-2251).
		[ , , $wide, $long ] = array_map( 'intval', explode( ' ', $art['box'] ) );
		self::assertNotSame( $wide, $long );
		self::assertSame( "aspect-ratio:{$wide}/{$long};inline-size:calc(var(--cbuild-graphic-room,70vh)*{$wide}/{$long})", $art['styles']['frame'] );
		$cut = $art['guides']['cut'];
		self::assertSame( sprintf( 'aspect-ratio:%d/%d;border-radius:50%%/%s%%', $cut['width'], $cut['height'], LayerPlace::decimal( 100 * $cut['rx'] / $cut['height'] ) ), $art['styles']['shape'], 'the cut line\'s box, its ends rounded' );
		$this->layers->attachments = array( 101 => 11 );
		self::assertArrayNotHasKey( 'art', $this->view( SlotKey::TRUCKS )['picture']['items'][0], 'a deck drawn by its layer takes the graphic as a layer' );
	}

	// Cowork's 1.12.0 review, #384 (D-3842): the cart's Edit build puts the build's own graphic back on the deck as it
	// opens, as a saved build's reopen does. Only Edit build's own link asks the cart, only a builder given the cart's
	// graphics and the editor asks it, and giving them leaves the builder it came from as it was.
	public function test_the_carts_edit_build_puts_its_own_graphic_back_on_the_deck(): void {
		$carts   = new class() implements CartArts {
			public function of( int $kit, string $build ): ?array {
				return 'carted' === $build ? array( 'art' => new SavedArt( 'abcdefabcdefabcdefabcdefabcdef12', '0,0,203200,0' ) ) : null;
			}
		};
		$builder = $this->builder();
		$carted  = $builder->withCarts( $carts );
		$link    = static fn( bool $cart, string $build = 'carted' ): BuildLink => new BuildLink( array( SlotKey::DECK => 101 ), null, SlotKey::DECK, replace: $build, cart: $cart );
		self::assertNotNull( $builder->show( self::KIT, $link( true ), self::BASE ) );
		self::assertSame( array(), $this->placed->kept, 'the builder it came from asks no cart' );
		self::assertNotNull( $carted->show( self::KIT, $link( false ), self::BASE ) );
		self::assertSame( array(), $this->placed->kept, 'a link that is not Edit build\'s puts nothing back' );
		self::assertNotNull( $carted->show( self::KIT, $link( true, 'other' ), self::BASE ) );
		self::assertSame( array(), $this->placed->kept, 'a build the cart does not hold puts nothing back' );
		self::assertNotNull( $this->builder( false )->withCarts( $carts )->show( self::KIT, $link( true ), self::BASE ), 'a builder with no editor' );
		self::assertSame( array(), $this->placed->kept, 'and one with no editor puts nothing back' );
		self::assertNotNull( $carted->show( self::KIT, $link( true ), self::BASE ) );
		self::assertSame( self::TOKEN, $this->placed->kept[ self::KIT ]['token'] ?? '', 'Edit build\'s own link' );
		self::assertSame( '0,0,203200,0', $this->placed->kept[ self::KIT ]['at'] ?? '' );
	}

	/**
	 * The builder's view at a step, the 8.0 in deck picked.
	 *
	 * @param string $step    The step.
	 * @param bool   $offered Whether the kit offers a graphic.
	 * @return array<string, mixed>
	 */
	private function view( string $step, bool $offered = true, int $deck = 101 ): array {
		$this->graphics->offering = $offered ? array( self::KIT ) : array();
		$shown         = $this->builder()->show( self::KIT, new BuildLink( array( SlotKey::DECK => $deck ), null, $step ), self::BASE );
		self::assertNotNull( $shown );
		return $shown['view'];
	}

	/**
	 * A slot's row of the review.
	 *
	 * @param array<string, mixed> $view The builder's view at the review.
	 * @param string               $slot The slot.
	 * @return array<string, mixed>
	 */
	private static function row( array $view, string $slot ): array {
		foreach ( $view['review']['items'] as $item ) {
			if ( $slot === $item['key'] ) {
				return $item;
			}
		}
		self::fail( "No {$slot} row." );
	}

	private function builder( bool $graphic = true, bool $proof = false ): Builder {
		$states  = Answers::buildState( $this->kits );
		$own     = new PlaceableGraphic( $this->graphics, $this->graphics );
		$placing  = new ArtPlacing( $states, $own, $this->graphics, $this->placed );
		$printing = $this->printing;
		$placing  = null === $printing ? $placing : $placing->withPrinting( $printing );
		$artwork = new LayerArtwork( $this->layers, $this->renditions );
		$builder = ( new Builder(
			$states,
			( Answers::state( $this->kits ) )->withArtwork( $artwork ),
			new BuilderView()
		) )->withScene( new SceneView( $artwork, new FakeComposedLayers() ) );
		$builder = ! $graphic ? $builder : $builder->withGraphic( new GraphicView( static fn(): ArtPlacing => $placing, fn(): InMemoryGraphics => $this->graphics, null === $printing ? null : static fn(): InMemoryPrintTerms => $printing ) );
		return ! $proof || null === $printing ? $builder : $builder->withProof( new ProofView( static fn(): ArtPlacing => $placing, static fn(): InMemoryPrintTerms => $printing ) );
	}
}
