<?php
/**
 * ArtPlacing's hold on the cart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Port\PlacedArts;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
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

	private const string TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	private InMemoryGraphics $graphics;

	/**
	 * The placements kept, by kit.
	 *
	 * @var array<int, array{token: string, at: string}>
	 */
	private array $kept = array();

	private ArtPlacing $placing;

	private InMemoryKits $kits;

	private FakeMoney $money;

	protected function setUp(): void {
		$this->graphics           = new InMemoryGraphics();
		$this->graphics->takers   = array( self::DECK );
		$this->graphics->asking   = GraphicOwner::session( 'mine' );
		$this->graphics->records[ self::TOKEN ] = new Graphic( self::TOKEN, GraphicOwner::session( 'mine' )->key, GraphicType::Png, 2550, 9600, 1000, new DateTimeImmutable( '2026-12-06', new DateTimeZone( 'UTC' ) ), 0 );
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
				),
			)
		);
		$placed        = new class( $this->kept ) implements PlacedArts {

			/**
			 * @param array<int, array{token: string, at: string}> $kept The placements.
			 */
			public function __construct( private array &$kept ) {}

			public function of( int $kit ): ?array {
				return $this->kept[ $kit ] ?? null;
			}

			public function keep( int $kit, string $token, string $at ): void {
				$this->kept[ $kit ] = array(
					'token' => $token,
					'at'    => $at,
				);
			}

			public function forget( int $kit ): void {
				unset( $this->kept[ $kit ] );
			}
		};
		$own           = new OwnGraphics( $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics ) );
		$this->placing = new ArtPlacing( new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), $this->money, new ShopFit() ), $own, $this->graphics, $placed );
		$this->kept    = array(
			self::KIT => array(
				'token' => self::TOKEN,
				'at'    => '0,0,215900,0',
			),
		);
	}

	public function test_a_build_whose_deck_shows_the_graphic_is_held(): void {
		self::assertTrue( $this->placing->holds( self::KIT, array( 'deck' => self::DECK ) ) );
	}

	public function test_nothing_placed_holds_nothing_and_reads_no_kit(): void {
		$this->kept = array();
		self::assertFalse( $this->placing->holds( self::KIT, array( 'deck' => self::DECK ) ) );
		self::assertSame( 0, $this->kits->read, 'nothing is worked out for a build with nothing placed' );
	}

	public function test_a_build_the_shop_cannot_price_is_left_to_the_builds_own_check(): void {
		$this->money->decimals = 9;
		self::assertFalse( $this->placing->holds( self::KIT, array( 'deck' => self::DECK ) ) );
	}

	public function test_a_deck_that_takes_none_holds_nothing(): void {
		self::assertFalse( $this->placing->holds( self::KIT, array( 'deck' => self::PLAIN ) ) );
	}

	public function test_a_graphic_deleted_or_replaced_holds_nothing(): void {
		unset( $this->graphics->records[ self::TOKEN ] );
		self::assertFalse( $this->placing->holds( self::KIT, array( 'deck' => self::DECK ) ) );
	}

	public function test_a_shopper_who_signed_in_mid_build_is_not_held_by_their_visits_graphic(): void {
		$this->graphics->asking = GraphicOwner::signedIn( 5 );
		self::assertFalse( $this->placing->holds( self::KIT, array( 'deck' => self::DECK ) ) );
	}

	public function test_a_kit_that_offers_none_or_is_gone_holds_nothing(): void {
		$this->graphics->offering = array();
		self::assertFalse( $this->placing->holds( self::KIT, array( 'deck' => self::DECK ) ) );
		$this->graphics->offering = array( 8 );
		$this->kept[8]            = $this->kept[ self::KIT ];
		self::assertFalse( $this->placing->holds( 8, array( 'deck' => self::DECK ) ), 'a kit the shop no longer has' );
	}
}
