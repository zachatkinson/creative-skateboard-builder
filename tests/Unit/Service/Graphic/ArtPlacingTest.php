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
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPlacedArts;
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

	private InMemoryPlacedArts $placed;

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
		$this->placed  = new InMemoryPlacedArts();
		$placed        = $this->placed;
		$own           = new OwnGraphics( $this->graphics, $this->graphics, $this->graphics, new GraphicRemoval( $this->graphics, $this->graphics, new FakeLogger() ) );
		$this->placing = new ArtPlacing( new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), $this->money, new ShopFit() ), $own, $this->graphics, $placed );
		$placed->keep( self::KIT, self::TOKEN, '0,0,215900,0' );
	}

	public function test_a_build_whose_deck_shows_the_graphic_is_held(): void {
		self::assertTrue( $this->placing->holds( self::KIT, array( 'deck' => self::DECK ) ) );
		// WooCommerce's add-to-cart form posts its IDs as text, read as the cart reads them (D-2221).
		self::assertTrue( $this->placing->holds( self::KIT, array( 'deck' => (string) self::DECK ) ), 'the form\'s picks' );
		self::assertFalse( $this->placing->holds( self::KIT, array( 'deck' => self::DECK . 'x' ) ), 'what is no ID picks no deck' );
	}

	public function test_nothing_placed_holds_nothing_and_reads_no_kit(): void {
		$this->placed->kept = array();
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
		$this->placed->kept[8]    = $this->placed->kept[ self::KIT ];
		self::assertFalse( $this->placing->holds( 8, array( 'deck' => self::DECK ) ), 'a kit the shop no longer has' );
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

	private function state( int $deck ): State {
		$state = ( new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), $this->money, new ShopFit() ) )->of( self::KIT, array( 'deck' => $deck ) );
		self::assertNotNull( $state );
		return $state;
	}
}
