<?php
/**
 * ArtPlacing's hold on the cart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintBand;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Service\OfferedDeck;
use CreativeBranding\SkateboardBuilder\Service\PlaceableGraphic;
use CreativeBranding\SkateboardBuilder\Service\RemovedGraphics;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPrintTerms;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPlacedArts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * The cart holds a build only while its editor would show the placed graphic (audit #3, spec review S1, D-2221).
 */
final class ArtPlacingTest extends TestCase {

	private const int KIT = 7;

	private const int DECK = 101;

	private const int PLAIN = 102;

	private const int UNMEASURED = 103;

	private const string OTHER = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

	private const string TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	private InMemoryGraphics $graphics;

	private InMemoryPlacedArts $placed;

	private ArtPlacing $placing;

	/** The placing as 1.9.0's container builds it, with no deck read alone. */
	private ArtPlacing $earlier;

	private InMemoryKits $kits;

	private FakeMoney $money;

	protected function setUp(): void {
		$this->graphics           = new InMemoryGraphics();
		$this->graphics->takers   = array( self::DECK );
		$this->graphics->asking   = GraphicOwner::session( 'mine' );
		$this->graphics->records[ self::TOKEN ] = KeptGraphics::png( self::TOKEN, GraphicOwner::session( 'mine' )->key, 2550, 9600, 1000, uploaded: self::uploaded() );
		$this->kits  = new InMemoryKits();
		$this->money = new FakeMoney();
		$kits        = $this->kits;
		$kits->add(
			self::KIT,
			KitDocuments::kit(),
			array(
				'deck' => array(
					Parts::of( array( 'deck_width' => '8.5', 'deck_length' => '32' ), self::DECK ),
					Parts::of( array( 'deck_width' => '8.5', 'deck_length' => '32' ), self::PLAIN ),
					Parts::of( array( 'deck_length' => '32' ), self::UNMEASURED ),
				),
			)
		);
		$this->placed  = new InMemoryPlacedArts();
		$placed        = $this->placed;
		$own           = new PlaceableGraphic( $this->graphics, $this->graphics );
		$this->earlier = new ArtPlacing( Answers::buildState( $kits, money: $this->money ), $own, $this->graphics, $placed );
		// As the container builds it: a placement's deck read alone (PERF-4, D-3055).
		$this->placing = $this->earlier->withOffered( new OfferedDeck( $kits, new InMemoryShopSettings(), $this->money ) );
		$placed->keep( self::KIT, self::TOKEN, '0,0,215900,0' );
	}

	/**
	 * Whether the build being added holds a graphic on its deck, as the cart asks it from 1.10.0: `GraphicCheckout::placed()`
	 * over this placing (PERF-5, D-3054). `ArtPlacing::holds()`, which asked it so before, went in 1.16.0 (D-4281).
	 *
	 * @param int          $kit   The kit product's ID.
	 * @param array<mixed> $picks The build's picks: slot key to part ID.
	 */
	private function holds( int $kit, array $picks ): bool {
		$checkout = new GraphicCheckout( Answers::buildState( $this->kits, money: $this->money ), $this->placing, new PlaceableGraphic( $this->graphics, $this->graphics ), $this->placed );
		return null !== $checkout->placed( $kit, $picks );
	}

	public function test_a_build_whose_deck_shows_the_graphic_is_held(): void {
		self::assertTrue( $this->holds( self::KIT, array( 'deck' => self::DECK ) ) );
		// WooCommerce's add-to-cart form posts its IDs as text, read as the cart reads them (D-2221).
		self::assertTrue( $this->holds( self::KIT, array( 'deck' => (string) self::DECK ) ), 'the form\'s picks' );
		self::assertFalse( $this->holds( self::KIT, array( 'deck' => self::DECK . 'x' ) ), 'what is no ID picks no deck' );
	}

	public function test_nothing_placed_holds_nothing_and_reads_no_kit(): void {
		$this->placed->kept = array();
		self::assertFalse( $this->holds( self::KIT, array( 'deck' => self::DECK ) ) );
		self::assertSame( 0, $this->kits->read, 'nothing is worked out for a build with nothing placed' );
	}

	public function test_a_build_the_shop_cannot_price_is_left_to_the_builds_own_check(): void {
		$this->money->decimals = 9;
		self::assertFalse( $this->holds( self::KIT, array( 'deck' => self::DECK ) ) );
	}

	public function test_a_deck_that_takes_none_holds_nothing(): void {
		self::assertFalse( $this->holds( self::KIT, array( 'deck' => self::PLAIN ) ) );
	}

	public function test_a_graphic_deleted_or_replaced_holds_nothing(): void {
		unset( $this->graphics->records[ self::TOKEN ] );
		self::assertFalse( $this->holds( self::KIT, array( 'deck' => self::DECK ) ), 'deleted' );
		// Replaced: the placement names a file that is now another shopper's (the 1.11.0 release audit's ALL-K5-11).
		$this->graphics->records[ self::TOKEN ] = KeptGraphics::png( self::TOKEN, GraphicOwner::session( 'theirs' )->key, 2550, 9600, 1000, uploaded: self::uploaded() );
		self::assertFalse( $this->holds( self::KIT, array( 'deck' => self::DECK ) ), 'replaced' );
		$this->graphics->records[ self::TOKEN ] = KeptGraphics::png( self::TOKEN, GraphicOwner::session( 'mine' )->key, 2550, 9600, 1000, uploaded: self::uploaded() );
		self::assertTrue( $this->holds( self::KIT, array( 'deck' => self::DECK ) ), 'and the shopper\'s own again holds' );
	}

	public function test_a_shopper_who_signed_in_mid_build_is_not_held_by_their_visits_graphic(): void {
		$this->graphics->asking = GraphicOwner::signedIn( 5 );
		self::assertFalse( $this->holds( self::KIT, array( 'deck' => self::DECK ) ) );
	}

	public function test_a_kit_that_offers_none_or_is_gone_holds_nothing(): void {
		$this->graphics->offering = array();
		self::assertFalse( $this->holds( self::KIT, array( 'deck' => self::DECK ) ) );
		$this->graphics->offering = array( 8 );
		$this->placed->kept[8]    = $this->placed->kept[ self::KIT ];
		self::assertFalse( $this->holds( 8, array( 'deck' => self::DECK ) ), 'a kit the shop no longer has' );
	}

	// ALL-C-1 (D-2391): the plain form asks before it keeps the file whether the deck it names can take the graphic, so
	// a deck sold out, no longer taking one, or a stale ID refuses the upload before anything is stored or counted. A
	// kit that offers none is not the deck's refusal: the upload says the build takes none.
	public function test_a_deck_the_kit_offers_a_graphic_for_refuses_one_it_cannot_place(): void {
		self::assertFalse( $this->placing->refusesDeck( self::KIT, self::DECK ), 'a deck that takes one' );
		self::assertTrue( $this->placing->refusesDeck( self::KIT, self::PLAIN ), 'a deck that takes none' );
		self::assertTrue( $this->placing->refusesDeck( self::KIT, 999 ), 'an ID that is no deck of the kit\'s deck step' );
		$this->money->decimals = 9;
		self::assertTrue( $this->placing->refusesDeck( self::KIT, self::DECK ), 'a build the shop cannot price places nothing' );
		$this->money->decimals    = 2;
		$this->graphics->offering = array();
		self::assertFalse( $this->placing->refusesDeck( self::KIT, self::PLAIN ), 'a kit that offers none is the upload\'s to refuse' );
	}

	public function test_the_graphic_shown_on_the_deck_is_what_a_saved_build_keeps(): void {
		$state = $this->state( self::DECK );
		self::assertEquals( new SavedArt( self::TOKEN, '0,0,215900,0' ), $this->placing->saved( $state ) );
		self::assertNull( $this->placing->saved( $this->state( self::PLAIN ) ), 'a deck that takes none keeps none' );
	}

	public function test_a_saved_build_opens_with_its_graphic_back_on_the_deck(): void {
		$this->placed->kept = array();
		self::assertFalse( $this->placing->reopen( self::KIT, new SavedArt( self::TOKEN, '10,20,100000,90' ) ) );
		self::assertSame(
			array(
				'token' => self::TOKEN,
				'at'    => '10,20,100000,90',
			),
			$this->placed->of( self::KIT )
		);
	}

	public function test_a_saved_build_whose_graphic_is_gone_opens_without_it_and_says_so(): void {
		unset( $this->graphics->records[ self::TOKEN ] );
		self::assertTrue( $this->placing->reopen( self::KIT, new SavedArt( self::TOKEN, '10,20,100000,90' ) ) );
		self::assertNull( $this->placed->of( self::KIT ), 'the visit\'s placement goes, as the build opens as saved' );
	}

	public function test_a_build_saved_with_no_graphic_opens_with_none_and_says_nothing(): void {
		self::assertFalse( $this->placing->reopen( self::KIT, null ) );
		self::assertNull( $this->placed->of( self::KIT ) );
	}

	public function test_a_placement_sent_by_numbers_is_checked_on_the_deck_and_kept(): void {
		$placed = $this->placing->place( self::KIT, self::DECK, self::TOKEN, new Placement( 99999999, -20, 100000, 450 ) );
		self::assertNotNull( $placed );
		self::assertSame( array( self::KIT, self::DECK, self::TOKEN ), array( $placed->kit, $placed->deck, $placed->graphic->token ) );
		// Held where the part on the deck reaches the size floor, and to one circle (Covering::kept(), #377, D-3820):
		// turned a quarter, its height runs across, so its middle may be the cut line's rail and half its height, less
		// the floor, a tenth of the 8.5 in deck's width (215,900), from the deck's.
		$cut    = $placed->size->cut();
		$across = (int) round( ( $cut->width + ( new ArtSize( $placed->graphic->width, $placed->graphic->height ) )->height( 100000 ) ) / 2 - 21590 );
		self::assertSame( $across . ',-20,100000,90', $placed->placed->placement->written() );
		self::assertSame(
			array(
				'token' => self::TOKEN,
				'at'    => $placed->placed->placement->written(),
			),
			$this->placed->of( self::KIT ),
			'what is kept is what was checked'
		);
	}

	public function test_a_framing_keeps_the_turn_of_the_graphic_placed_and_resets_another(): void {
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,215900,90' );
		$fit = $this->placing->place( self::KIT, self::DECK, self::TOKEN, Frame::Fit );
		self::assertSame( 90, $fit?->placed->placement->turn, 'Fit keeps the turn of the graphic as it was placed' );
		$this->graphics->records[ self::OTHER ] = KeptGraphics::png( self::OTHER, GraphicOwner::session( 'mine' )->key, 2550, 9600, 1000, uploaded: self::uploaded() );
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,215900,90' );
		$other = $this->placing->place( self::KIT, self::DECK, self::OTHER, Frame::Fit );
		self::assertSame( 0, $other?->placed->placement->turn, 'another graphic is placed as it is first placed, unturned' );
		self::assertSame( self::OTHER, $this->placed->of( self::KIT )['token'] ?? null );
		$this->placed->kept = array();
		self::assertSame( 0, $this->placing->place( self::KIT, self::DECK, self::TOKEN, Frame::Fit )?->placed->placement->turn, 'nothing placed yet' );
	}

	// #423 (D-4229): a framing sent with the placement the editor shows starts from it, not from the one kept before.
	public function test_a_framing_starts_from_the_placement_the_editor_shows_where_one_is_sent(): void {
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,215900,0' );
		$fit = $this->placing->place( self::KIT, self::DECK, self::TOKEN, Frame::Fit, new Placement( 0, 0, 50800, 90 ) );
		self::assertSame( 90, $fit?->placed->placement->turn, 'the turn the editor shows' );
	}

	public function test_a_graphic_not_the_shoppers_is_not_placed_and_reads_no_kit(): void {
		$this->placed->kept     = array();
		$this->graphics->asking = GraphicOwner::signedIn( 5 );
		self::assertNull( $this->placing->place( self::KIT, self::DECK, self::TOKEN, Frame::Fit ) );
		self::assertSame( 0, $this->kits->read, 'no deck is measured for a graphic the shopper may not see' );
		self::assertSame( array(), $this->placed->kept );
	}

	// The 1.13.0 release audit's SEC-3 (D-3900): staff with manage_woocommerce read any graphic (D-2104, D-2832), but
	// place, cart and order only their own, so a customer's upload is never put on staff's order and kept from its owner.
	public function test_staff_read_a_customers_graphic_but_place_it_nowhere(): void {
		$this->graphics->asking = GraphicOwner::signedIn( 5 );
		$this->graphics->staff  = true;
		self::assertNull( $this->placing->placedOn( $this->state( self::DECK ) ), 'a customer\'s token in staff\'s visit shows nothing' );
		self::assertFalse( $this->holds( self::KIT, array( 'deck' => self::DECK ) ), 'nor holds the cart' );
		self::assertFalse( $this->placing->waiting( $this->state( self::PLAIN ) ), 'nor waits for a deck that takes it' );
		self::assertTrue( $this->placing->reopen( self::KIT, new SavedArt( self::TOKEN, '10,20,100000,90' ) ), 'a build saved with it opens without it' );
		self::assertNull( $this->placing->place( self::KIT, self::DECK, self::TOKEN, Frame::Fit ), 'nor is it placed' );
		self::assertSame( array(), $this->placed->kept );
	}

	public function test_a_deck_that_cannot_take_the_graphic_places_nothing(): void {
		$this->graphics->takers = array( self::DECK, self::UNMEASURED );
		foreach ( array( self::PLAIN, self::UNMEASURED ) as $deck ) {
			self::assertNull( $this->placing->place( self::KIT, $deck, self::TOKEN, Frame::Fit ), (string) $deck );
		}
		self::assertSame( '0,0,215900,0', $this->placed->of( self::KIT )['at'] ?? null, 'what was kept stays' );
	}

	// The release audit's PERF-4 (D-3055): a placement read every slot's parts and walked the fit engine to learn that
	// its deck is one the kit's deck step offers. It reads the one deck, and the answer is the same.
	public function test_a_placement_reads_the_one_deck_and_works_no_build_out(): void {
		$sent   = new Placement( 10, -20, 100000, 45 );
		$placed = $this->placing->place( self::KIT, self::DECK, self::TOKEN, $sent );
		self::assertNotNull( $placed );
		self::assertSame( 0, $this->kits->offered, 'no slot\'s parts are read' );
		self::assertSame( array( self::DECK ), $this->kits->picked, 'the deck alone is' );
		self::assertEquals( $this->earlier->place( self::KIT, self::DECK, self::TOKEN, $sent ), $placed, 'as working the build out answers' );
		self::assertGreaterThan( 0, $this->kits->offered, 'which an earlier container\'s placing still does' );
	}

	public function test_a_shop_whose_builds_cannot_be_priced_places_nothing_and_reads_no_deck(): void {
		$this->money->decimals = 9;
		self::assertNull( $this->placing->place( self::KIT, self::DECK, self::TOKEN, Frame::Fit ) );
		self::assertSame( array(), $this->kits->picked, 'refused before the deck is read' );
		self::assertTrue( $this->placing->refusesDeck( self::KIT, self::DECK ) );
		self::assertNull( $this->earlier->place( self::KIT, self::DECK, self::TOKEN, Frame::Fit ), 'as before' );
	}

	public function test_an_earlier_containers_placing_refuses_the_same_decks(): void {
		$this->graphics->takers = array( self::DECK, self::UNMEASURED, 999 );
		foreach ( array( self::PLAIN, self::UNMEASURED, 999 ) as $deck ) {
			self::assertNull( $this->earlier->place( self::KIT, $deck, self::TOKEN, Frame::Fit ), (string) $deck );
			self::assertNull( $this->placing->place( self::KIT, $deck, self::TOKEN, Frame::Fit ), (string) $deck );
		}
		$this->graphics->offering = array( self::KIT, 8 );
		self::assertTrue( $this->earlier->refusesDeck( 8, self::DECK ), 'a kit the shop no longer has' );
		self::assertFalse( $this->earlier->refusesDeck( self::KIT, self::DECK ) );
		self::assertFalse( $this->placing->refusesDeck( self::KIT, self::DECK ) );
	}

	public function test_a_deck_with_no_width_shows_no_graphic(): void {
		$this->graphics->takers = array( self::DECK, self::UNMEASURED );
		self::assertNull( $this->placing->placedOn( $this->state( self::UNMEASURED ) ) );
	}

	public function test_a_deck_the_kits_deck_step_does_not_count_or_a_kit_gone_is_refused(): void {
		$this->graphics->takers = array( self::DECK, 999 );
		self::assertTrue( $this->placing->refusesDeck( self::KIT, 999 ), 'a deck the kit does not offer, though it takes one' );
		$this->graphics->offering = array( self::KIT, 8 );
		self::assertTrue( $this->placing->refusesDeck( 8, self::DECK ), 'a kit the shop no longer has' );
	}

	public function test_removing_takes_the_graphic_off_its_kits_deck_alone(): void {
		$this->placed->keep( 8, self::TOKEN, '0,0,215900,0' );
		$this->placing->remove( self::KIT );
		self::assertNull( $this->placed->of( self::KIT ) );
		self::assertNotNull( $this->placed->of( 8 ) );
		self::assertTrue( isset( $this->graphics->records[ self::TOKEN ] ), 'the graphic stays uploaded, by a placing an earlier container builds' );
	}

	// #300 (D-2737): from 1.10.0 Remove graphic deletes the upload, unless a line of the cart, a build the shopper saved
	// or an order holds it; a kit with nothing on its deck deletes nothing.
	public function test_removing_deletes_the_graphic_nothing_else_holds(): void {
		$saved   = new InMemorySavedBuilds();
		$placing = $this->placing->withRemoved( new RemovedGraphics( KeptGraphics::own( $this->graphics ), $saved, $this->graphics, $this->graphics ) );
		self::assertNotSame( $this->placing, $placing, 'a copy' );
		$this->graphics->carted = array( self::TOKEN );
		$placing->remove( self::KIT );
		self::assertArrayHasKey( self::TOKEN, $this->graphics->records, 'a line of the cart holds it' );
		$this->graphics->carted = array();
		$this->graphics->asking = GraphicOwner::signedIn( 5 );
		$this->graphics->records[ self::TOKEN ] = KeptGraphics::png( self::TOKEN, GraphicOwner::signedIn( 5 )->key, 2550, 9600, 1000, uploaded: self::uploaded() );
		$at = self::uploaded();
		$saved->put( new SavedBuild( '0b6a9c3e-0f5d-4c1e-9a2b-3c4d5e6f7a8b', 5, self::KIT, array(), false, 'Other', $at, $at ) );
		$saved->put( new SavedBuild( '1b6a9c3e-0f5d-4c1e-9a2b-3c4d5e6f7a8b', 5, self::KIT, array(), false, 'Mine', $at, $at, null, new SavedArt( self::TOKEN, '0,0,215900,0' ) ) );
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,215900,0' );
		$placing->remove( self::KIT );
		self::assertArrayHasKey( self::TOKEN, $this->graphics->records, 'a build they saved holds it' );
		$saved->delete( 5, '1b6a9c3e-0f5d-4c1e-9a2b-3c4d5e6f7a8b' );
		$this->graphics->records[ self::TOKEN ] = KeptGraphics::png( self::TOKEN, GraphicOwner::signedIn( 5 )->key, 2550, 9600, 1000, array( 7 ), $at );
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,215900,0' );
		$placing->remove( self::KIT );
		self::assertArrayHasKey( self::TOKEN, $this->graphics->records, 'an order holds it' );
		$this->graphics->records[ self::TOKEN ] = KeptGraphics::png( self::TOKEN, GraphicOwner::signedIn( 5 )->key, 2550, 9600, 1000, uploaded: $at );
		$placing->remove( self::KIT );
		self::assertArrayHasKey( self::TOKEN, $this->graphics->records, 'nothing on the deck, nothing deleted' );
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,215900,0' );
		$placing->remove( self::KIT );
		self::assertArrayNotHasKey( self::TOKEN, $this->graphics->records, 'deleted once nothing holds it' );
		self::assertNull( $this->placed->of( self::KIT ) );
	}

	// The release audit's SEC-7 (D-2833): "Use another image" places a second graphic where the first was, and the
	// first is let go under Remove's holds: deleted where nothing holds it, kept where the cart does.
	public function test_another_graphic_placed_lets_go_of_the_one_it_replaces(): void {
		$placing = $this->placing->withRemoved( new RemovedGraphics( KeptGraphics::own( $this->graphics ), new InMemorySavedBuilds(), $this->graphics, $this->graphics ) );
		$at      = self::uploaded();
		$third   = 'cccccccccccccccccccccccccccccccc';
		foreach ( array( self::OTHER, $third ) as $token ) {
			$this->graphics->records[ $token ] = KeptGraphics::png( $token, GraphicOwner::session( 'mine' )->key, 2550, 9600, 1000, uploaded: $at );
		}
		self::assertNotNull( $placing->place( self::KIT, self::DECK, self::TOKEN, Frame::Fill ) );
		self::assertArrayHasKey( self::TOKEN, $this->graphics->records, 'the same graphic placed again stays' );
		self::assertNull( $placing->place( self::KIT, self::PLAIN, self::OTHER, Frame::Fit ) );
		self::assertArrayHasKey( self::TOKEN, $this->graphics->records, 'a placement refused replaces nothing' );
		self::assertNotNull( $this->placing->place( self::KIT, self::DECK, self::OTHER, Frame::Fit ) );
		self::assertArrayHasKey( self::TOKEN, $this->graphics->records, 'a placing an earlier container builds keeps it uploaded' );
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,215900,0' );
		self::assertNotNull( $placing->place( self::KIT, self::DECK, self::OTHER, Frame::Fit ) );
		self::assertArrayNotHasKey( self::TOKEN, $this->graphics->records, 'the one replaced is deleted' );
		self::assertArrayHasKey( self::OTHER, $this->graphics->records, 'the one placed stays' );
		$this->graphics->carted = array( self::OTHER );
		self::assertNotNull( $placing->place( self::KIT, self::DECK, $third, Frame::Fit ) );
		self::assertArrayHasKey( self::OTHER, $this->graphics->records, 'a line of the cart holds the one replaced' );
		self::assertSame( $third, $this->placed->of( self::KIT )['token'] ?? null );
		$this->placed->kept = array();
		$this->graphics->carted = array();
		self::assertNotNull( $placing->place( self::KIT, self::DECK, $third, Frame::Fit ) );
		self::assertArrayHasKey( self::OTHER, $this->graphics->records, 'nothing was on the deck, nothing deleted' );
	}

	// D-2511: given the shop's printing settings, the deck is measured with its bleed, 1/4 in here; the placing it was
	// made from keeps 1/8 in.
	public function test_the_deck_is_measured_with_the_shops_bleed_where_given(): void {
		$terms           = new InMemoryPrintTerms();
		$terms->settings = array( 'graphic_print_bleed' => '0.25' );
		$wider           = $this->placing->withPrinting( $terms )->placedOn( $this->state( self::DECK ) );
		$eighth          = $this->placing->placedOn( $this->state( self::DECK ) );
		self::assertNotNull( $wider );
		self::assertNotNull( $eighth );
		self::assertSame( 215900 + 12700, $wider->size->bleed()->width );
		self::assertSame( 215900 + 6350, $eighth->size->bleed()->width, 'the placing it came from, as it was' );
	}

	// #323 (D-3182): the band is read against the shop's floor, where it has its printing settings; 100 without.
	public function test_the_graphic_is_checked_against_the_shops_floor_where_given(): void {
		$terms           = new InMemoryPrintTerms();
		$terms->settings = array( 'graphic_least_dpi' => 150 );
		$floored         = $this->placing->withPrinting( $terms );
		// 2,550 px over 21.25 in is 120 DPI.
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,539750,0' );
		$held = $floored->placedOn( $this->state( self::DECK ) );
		self::assertNotNull( $held );
		self::assertSame( 120, $held->placed->dpi );
		self::assertSame( PrintBand::Low, $held->placed->band, 'under the shop\'s 150' );
		self::assertSame( PrintBand::Soft, $this->placing->placedOn( $this->state( self::DECK ) )?->placed->band, 'the placing it came from, on 100' );
		self::assertSame( PrintBand::Low, $floored->place( self::KIT, self::DECK, self::TOKEN, new Placement( 0, 0, 539750, 0 ) )?->placed->band, 'placed by numbers' );
		self::assertSame( PrintBand::Soft, $this->placing->withPrinting( new InMemoryPrintTerms() )->place( self::KIT, self::DECK, self::TOKEN, new Placement( 0, 0, 539750, 0 ) )?->placed->band, 'settings with no floor read as 100' );
	}

	private function state( int $deck ): State {
		$state = ( Answers::buildState( $this->kits, money: $this->money ) )->of( self::KIT, array( 'deck' => $deck ) );
		self::assertNotNull( $state );
		return $state;
	}

	/**
	 * When the tests' graphics were uploaded.
	 */
	private static function uploaded(): DateTimeImmutable {
		return new DateTimeImmutable( '2026-12-06', new DateTimeZone( 'UTC' ) );
	}
}
