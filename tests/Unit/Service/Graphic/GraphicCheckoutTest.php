<?php
/**
 * GraphicCheckout.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Port\PlacedArts;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use DateTimeImmutable;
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

	/** @var array<int, array{token: string, at: string}> */
	private array $placed = array();

	/** @var list<int> */
	private array $taking = array( 101, 102, 103 );

	private bool $offered = true;

	protected function setUp(): void {
		$this->kits = new InMemoryKits();
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$this->graphics = new InMemoryGraphics();
		$this->graphics->add( new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, 2550, 9600, 5, new DateTimeImmutable( '@1800000000' ), 0 ) );
		$this->placed[ self::KIT ] = array(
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
		$this->placed[ self::KIT ]['at'] = '0,0,323851,0';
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
		$picks        = array( SlotKey::DECK => self::DECK );
		$this->taking = array( 101, 102 );
		self::assertNull( $this->checkout()->placed( self::KIT, $picks ) );
		$this->taking  = array( 101, 102, 103 );
		$this->offered = false;
		self::assertNull( $this->checkout()->placed( self::KIT, $picks ) );
		$this->offered = true;
		$this->placed  = array();
		$read          = $this->kits->read;
		self::assertNull( $this->checkout()->placed( self::KIT, $picks ) );
		self::assertSame( $read, $this->kits->read, 'with nothing kept for the kit, no kit is read' );
	}

	public function test_a_build_the_shop_cannot_price_holds_none(): void {
		$this->kits->add( self::KIT, Shop::kit( array(), true ), Shop::parts() );
		$money           = new FakeMoney();
		$money->decimals = 99;
		$states          = new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), $money, new ShopFit() );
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
		$this->graphics->asking = GraphicOwner::signedIn( 1 );
		$this->graphics->remove( self::TOKEN );
		self::assertTrue( $this->checkout()->gone( $line ), 'deleted since' );
	}

	/**
	 * The checkout, over the fakes as they stand.
	 *
	 * @param BuildState|null $states The kit's states, or null for the shop's.
	 */
	private function checkout( ?BuildState $states = null ): GraphicCheckout {
		$states ??= new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() );
		$own      = new OwnGraphics( $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ) );
		$decks    = new class( $this->offered, $this->taking ) implements GraphicDecks {
			/**
			 * @param list<int> $taking
			 */
			public function __construct( private bool $offered, private array $taking ) {}

			public function offered( int $kit ): bool {
				return $this->offered;
			}

			public function takes( int $part ): bool {
				return in_array( $part, $this->taking, true );
			}

			public function taking( int ...$decks ): array {
				return array_values( array_intersect( $decks, $this->taking ) );
			}
		};
		$placed   = new class( $this->placed ) implements PlacedArts {
			/**
			 * @param array<int, array{token: string, at: string}> $placed
			 */
			public function __construct( private array $placed ) {}

			public function of( int $kit ): ?array {
				return $this->placed[ $kit ] ?? null;
			}

			public function keep( int $kit, string $token, string $at ): void {
				$this->placed[ $kit ] = compact( 'token', 'at' );
			}

			public function forget( int $kit ): void {
				unset( $this->placed[ $kit ] );
			}
		};
		return new GraphicCheckout( $states, new ArtPlacing( $states, $own, $decks, $placed ), $own, $placed );
	}
}
