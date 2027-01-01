<?php
/**
 * GraphicCheckout.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Cart\SentConfirmations;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicSoftKey;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Service\PlaceableGraphic;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPlacedArts;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3): the deck sent is read again through the kit's own state, the
 * placement is the server's, and the deck's line carries what the print file needs (D-2204, D-2205).
 */
final class GraphicCheckoutTest extends TestCase {

	private const TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	private const KIT = 900;

	/** The shop's 8.5 in deck. */
	private const DECK = 103;

	private InMemoryKits $kits;

	private InMemoryGraphics $graphics;

	private InMemoryPlacedArts $placed;

	protected function setUp(): void {
		$this->kits = new InMemoryKits();
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$this->graphics           = new InMemoryGraphics();
		$this->graphics->offering = array( self::KIT );
		$this->graphics->takers   = array( 101, 102, 103 );
		$this->placed             = new InMemoryPlacedArts();
		$this->graphics->add( KeptGraphics::png( self::TOKEN, GraphicOwner::signedIn( 1 )->key, 2550, 9600, 5 ) );
		$this->placed->kept[ self::KIT ] = array(
			'token' => self::TOKEN,
			'at'    => '0,0,215900,0',
		);
	}

	public function test_a_placed_graphic_confirmed_on_a_deck_that_takes_it_goes_with_its_line(): void {
		$checkout = $this->checkout();
		$placed   = $checkout->placed( self::KIT, array( SlotKey::DECK => self::DECK ) );
		self::assertNotNull( $placed );
		self::assertNull( $checkout->refusal( $placed, self::DECK, true, true ) );
		self::assertSame( OrderRefusal::Unconfirmed, $checkout->refusal( $placed, self::DECK, true, false ) );
		self::assertSame( OrderRefusal::Unconfirmed, $checkout->refusal( $placed, self::DECK, false, true ) );
		$line = $checkout->line( $placed );
		self::assertSame( self::TOKEN, $line->token );
		self::assertSame( self::KIT, $line->kit );
		self::assertSame( self::DECK, $line->deck );
		self::assertEquals( new Placement( 0, 0, 215900, 0 ), $line->placement );
		self::assertSame( 300, $line->dpi );
		self::assertSame( 215900, $line->width, '8.5 in' );
		self::assertSame( 812800, $line->length, '32 in' );
	}

	// #323 (D-3171): a graphic in the soft band, 2,550 px over 12.75 in plus a micrometre, 199 DPI, goes with the third
	// box ticked; a caller that sends none, as 1.10.0's did, is read as ticked.
	public function test_a_soft_graphic_is_judged_on_the_third_box_and_one_not_sent_reads_as_ticked(): void {
		$this->placed->kept[ self::KIT ]['at'] = '0,0,323851,0';
		$checkout                        = $this->checkout();
		$placed                          = $checkout->placed( self::KIT, array( SlotKey::DECK => self::DECK ) );
		self::assertNotNull( $placed );
		self::assertSame( 199, $placed->placed->dpi );
		self::assertSame( OrderRefusal::Unconfirmed, $checkout->refusal( $placed, self::DECK, true, true, false ) );
		self::assertNull( $checkout->refusal( $placed, self::DECK, true, true, true ) );
		self::assertNull( $checkout->refusal( $placed, self::DECK, true, true ) );
	}

	// The release audit's PERF-5 (D-3054): the cart's add worked the build out to learn it held a graphic, again to
	// judge it and again for the deck's line. It is worked out once, and the judging and the line read what it gave.
	public function test_the_build_is_worked_out_once_for_the_judging_and_the_line(): void {
		$checkout = $this->checkout();
		$placed   = $checkout->placed( self::KIT, array( SlotKey::DECK => (string) self::DECK ) );
		self::assertNotNull( $placed, 'a form\'s IDs are text' );
		$read = $this->kits->read;
		self::assertSame( 1, $read, 'the kit read once' );
		self::assertNull( $checkout->refusal( $placed, self::DECK, true, true ) );
		self::assertSame( self::DECK, $checkout->line( $placed )->deck );
		self::assertSame( $read, $this->kits->read, 'and not again' );
	}

	public function test_the_line_is_the_deck_the_build_counts_read_through_the_kits_own_state(): void {
		$checkout = $this->checkout();
		$placed   = $checkout->placed( self::KIT, array( SlotKey::DECK => 101 ) );
		self::assertNotNull( $placed );
		self::assertSame( 203200, $checkout->line( $placed )->width, 'the 8.0 in deck' );
		self::assertSame( OrderRefusal::NotOnDeck, $checkout->refusal( $placed, self::DECK, true, true ), 'another deck sent than the one the build counts' );
		self::assertNull( $checkout->placed( self::KIT, array() ), 'no deck' );
		self::assertNull( $checkout->placed( self::KIT, array( SlotKey::DECK => 0 ) ) );
		self::assertNull( $checkout->placed( self::KIT, array( SlotKey::DECK => 'x' ) ), 'what is no ID is no pick' );
		self::assertNull( $checkout->placed( self::KIT, array( SlotKey::DECK => 139 ) ), 'a truck is no deck' );
		self::assertNull( $checkout->placed( self::KIT, array( SlotKey::DECK => 999 ) ), 'not the shop\'s' );
		self::assertNull( $checkout->placed( 901, array( SlotKey::DECK => self::DECK ) ), 'no such kit' );
	}

	public function test_nothing_goes_where_nothing_is_placed_the_kit_offers_none_or_the_deck_takes_none(): void {
		$picks                  = array( SlotKey::DECK => self::DECK );
		$this->graphics->takers = array( 101, 102 );
		self::assertNull( $this->checkout()->placed( self::KIT, $picks ) );
		$this->graphics->takers   = array( 101, 102, 103 );
		$this->graphics->offering = array();
		self::assertNull( $this->checkout()->placed( self::KIT, $picks ) );
		$this->graphics->offering = array( self::KIT );
		$this->placed->kept       = array();
		$read                     = $this->kits->read;
		self::assertNull( $this->checkout()->placed( self::KIT, $picks ) );
		self::assertSame( $read, $this->kits->read, 'with nothing kept for the kit, no kit is read' );
	}

	public function test_a_build_the_shop_cannot_price_holds_none(): void {
		$this->kits->add( self::KIT, Shop::kit( array(), true ), Shop::parts() );
		$money           = new FakeMoney();
		$money->decimals = 99;
		$states          = Answers::buildState( $this->kits, money: $money );
		self::assertNull( $this->checkout( $states )->placed( self::KIT, array( SlotKey::DECK => self::DECK ) ) );
	}

	// A4's audit, A-1 (D-2684): a deck's cart line whose graphic was deleted after it was carted, or is no longer the
	// shopper's, is gone; one still kept is not, and a line that carries no graphic never is. It does not cover the
	// checkout's hooks, which `GraphicCheckoutTest` (integration) covers.
	public function test_a_carted_graphic_deleted_since_or_not_the_shoppers_is_gone(): void {
		$this->graphics->asking = GraphicOwner::signedIn( 1 );
		$line                   = array(
			'token'  => self::TOKEN,
			'kit'    => self::KIT,
			'deck'   => self::DECK,
			'at'     => '0,0,215900,0',
			'dpi'    => 300,
			'width'  => 215900,
			'length' => 812800,
		);
		self::assertFalse( $this->checkout()->gone( $line ) );
		self::assertFalse( $this->checkout()->gone( null ), 'a line with no graphic' );
		self::assertFalse( $this->checkout()->gone( array( 'token' => 'nope' ) ), 'nothing that reads as a graphic\'s line' );
		$this->graphics->asking = GraphicOwner::signedIn( 2 );
		self::assertTrue( $this->checkout()->gone( $line ), 'another shopper\'s' );
		// The 1.13.0 release audit's SEC-3 (D-3900): staff read any graphic, but order only their own.
		$this->graphics->staff = true;
		self::assertTrue( $this->checkout()->gone( $line ), 'another shopper\'s, in staff\'s cart' );
		$this->graphics->staff  = false;
		$this->graphics->asking = GraphicOwner::signedIn( 1 );
		$this->graphics->remove( self::TOKEN );
		self::assertTrue( $this->checkout()->gone( $line ), 'deleted since' );
	}

	// The 1.13.0 release audit's SRV-1 (D-3872): a complete's add and a deck's added alone are judged by one rule, the
	// confirmations read from what the add sent, each as its own tick.
	public function test_the_adds_confirmations_are_judged_each_on_its_own_tick(): void {
		$this->placed->kept[ self::KIT ]['at'] = '0,0,323851,0';
		$judging                         = new SentConfirmations( $this->checkout() );
		$placed                          = $this->checkout()->placed( self::KIT, array( SlotKey::DECK => self::DECK ) );
		self::assertNotNull( $placed );
		$all = array(
			GraphicLineKeys::PROOF  => '1',
			GraphicLineKeys::RIGHTS => '1',
			GraphicSoftKey::SOFT    => '1',
		);
		$line = $judging->judged( $placed, self::DECK, $all );
		self::assertInstanceOf( GraphicLine::class, $line );
		self::assertSame( self::DECK, $line->deck );
		foreach ( array( GraphicLineKeys::PROOF, GraphicSoftKey::SOFT ) as $missing ) {
			$sent = $all;
			unset( $sent[ $missing ] );
			self::assertSame( OrderRefusal::Unconfirmed, $judging->judged( $placed, self::DECK, $sent ), $missing . ' not ticked' );
		}
		// From 1.16.0 the one box answers for the rights where they are not sent; sent unticked, they are not given
		// (#442, D-4270).
		$sent = $all;
		unset( $sent[ GraphicLineKeys::RIGHTS ] );
		self::assertInstanceOf( GraphicLine::class, $judging->judged( $placed, self::DECK, $sent ), 'the one box' );
		$sent[ GraphicLineKeys::RIGHTS ] = '0';
		self::assertSame( OrderRefusal::Unconfirmed, $judging->judged( $placed, self::DECK, $sent ), 'rights sent unticked' );
		self::assertSame( OrderRefusal::NotOnDeck, $judging->judged( $placed, 101, $all ), 'on the deck the add counts' );
		self::assertSame( OrderRefusal::Unconfirmed, $judging->judged( $placed, self::DECK, 'no add' ) );
	}

	/**
	 * The checkout, over the fakes as they stand.
	 *
	 * @param BuildState|null $states The kit's states, or null for the shop's.
	 */
	private function checkout( ?BuildState $states = null ): GraphicCheckout {
		$states ??= Answers::buildState( $this->kits );
		$own      = new PlaceableGraphic( $this->graphics, $this->graphics );
		return new GraphicCheckout( $states, new ArtPlacing( $states, $own, $this->graphics, $this->placed ), $own, $this->placed );
	}
}
