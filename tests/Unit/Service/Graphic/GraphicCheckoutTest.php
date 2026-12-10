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
		self::assertTrue( $checkout->holds( self::KIT, array( SlotKey::DECK => self::DECK ) ) );
		self::assertNull( $checkout->refusal( self::KIT, self::DECK, true, true ) );
		self::assertSame( OrderRefusal::Unconfirmed, $checkout->refusal( self::KIT, self::DECK, true, false ) );
		self::assertSame( OrderRefusal::Unconfirmed, $checkout->refusal( self::KIT, self::DECK, false, true ) );
		$line = $checkout->line( self::KIT, self::DECK );
		self::assertNotNull( $line );
		self::assertSame( self::TOKEN, $line->token );
		self::assertSame( self::KIT, $line->kit );
		self::assertSame( self::DECK, $line->deck );
		self::assertEquals( new Placement( 0, 0, 215900, 0 ), $line->placement );
		self::assertSame( 300, $line->dpi );
		self::assertSame( 215900, $line->width, '8.5 in' );
		self::assertSame( 812800, $line->length, '32 in' );
	}

	public function test_the_line_is_the_decks_sent_read_through_the_kits_own_state(): void {
		$checkout = $this->checkout();
		self::assertSame( 203200, $checkout->line( self::KIT, 101 )?->width, 'the 8.0 in deck' );
		self::assertNull( $checkout->line( self::KIT, 0 ) );
		self::assertNull( $checkout->line( self::KIT, -1 ) );
		self::assertNull( $checkout->line( self::KIT, 139 ), 'a truck is no deck' );
		self::assertNull( $checkout->line( self::KIT, 999 ), 'not the shop\'s' );
		self::assertSame( OrderRefusal::NotOnDeck, $checkout->refusal( self::KIT, 999, true, true ) );
		self::assertNull( $checkout->line( 901, self::DECK ), 'no such kit' );
	}

	public function test_nothing_goes_where_nothing_is_placed_the_kit_offers_none_or_the_deck_takes_none(): void {
		$this->taking = array( 101, 102 );
		self::assertSame( OrderRefusal::NotOnDeck, $this->checkout()->refusal( self::KIT, self::DECK, true, true ) );
		$this->taking  = array( 101, 102, 103 );
		$this->offered = false;
		self::assertFalse( $this->checkout()->holds( self::KIT, array( SlotKey::DECK => self::DECK ) ) );
		self::assertNull( $this->checkout()->line( self::KIT, self::DECK ) );
		$this->offered = true;
		$this->placed  = array();
		self::assertFalse( $this->checkout()->holds( self::KIT, array( SlotKey::DECK => self::DECK ) ) );
		self::assertNull( $this->checkout()->line( self::KIT, self::DECK ) );
	}

	public function test_a_build_the_shop_cannot_price_has_no_line(): void {
		$this->kits->add( self::KIT, Shop::kit( array(), true ), Shop::parts() );
		$money           = new FakeMoney();
		$money->decimals = 99;
		$states          = new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), $money, new ShopFit() );
		self::assertNull( $this->checkout( $states )->line( self::KIT, self::DECK ) );
		self::assertSame( OrderRefusal::NotOnDeck, $this->checkout( $states )->refusal( self::KIT, self::DECK, true, true ) );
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
		return new GraphicCheckout( $states, new ArtPlacing( $states, $own, $decks, $placed ), $own );
	}
}
