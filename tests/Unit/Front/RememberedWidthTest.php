<?php
/**
 * A signed-in customer's deck width, from their saved builds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\RememberedWidth;
use CreativeBranding\SkateboardBuilder\Port\LastSavedBuild;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * Spec (configurator): The deck's width first, "Remembered": the width of the deck in the build a customer saved last,
 * where this kit offers that deck, and nothing otherwise (D-242).
 */
final class RememberedWidthTest extends TestCase {

	private const int KIT = 77;

	private const int USER = 7;

	private InMemorySavedBuilds $store;

	private RememberedWidth $remembered;

	protected function setUp(): void {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$this->store      = new InMemorySavedBuilds();
		$saved            = new SavedBuilds( $this->store, new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ), new CountingUuids(), new FakeClock(), new FakeLogger(), null, $kits );
		$this->remembered = new RememberedWidth( $saved, $kits );
		$GLOBALS['cbuild_test_user'] = self::USER;
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_user'] );
	}

	private function saved( int $deck ): void {
		$at = new DateTimeImmutable( '2026-11-02', new DateTimeZone( 'UTC' ) );
		$this->store->put( new SavedBuild( 'a', self::USER, self::KIT, array( SlotKey::DECK => $deck ), true, 'Mine', $at, $at ) );
	}

	public function test_the_width_is_the_deck_of_the_build_saved_last(): void {
		$this->saved( 102 );
		self::assertSame( '8.25in', $this->remembered->of( self::KIT ) );
	}

	// The release audit's ALL-D-4 (D-3026): given the port that reads one build, the list is not asked.
	public function test_given_the_last_build_alone_the_width_is_its_decks_and_the_list_is_not_read(): void {
		$this->saved( 101 );
		$at   = new DateTimeImmutable( '2026-11-03', new DateTimeZone( 'UTC' ) );
		$last = new class( new SavedBuild( 'b', self::USER, self::KIT, array( SlotKey::DECK => 102 ), true, 'Last', $at, $at ) ) implements LastSavedBuild {

			/**
			 * The users asked for.
			 *
			 * @var list<int>
			 */
			public array $asked = array();

			public function __construct( private SavedBuild $build ) {}

			public function last( int $user ): ?SavedBuild {
				$this->asked[] = $user;
				return $this->build;
			}
		};
		$remembered = $this->remembered->withLast( $last );
		self::assertSame( '8.25in', $remembered->of( self::KIT ), 'the last build\'s deck, not the list\'s' );
		self::assertSame( array( self::USER ), $last->asked );
		self::assertSame( '8in', $this->remembered->of( self::KIT ), 'the copy without it reads the list, as 1.9.0\'s container builds it' );
		$GLOBALS['cbuild_test_user'] = 0;
		self::assertSame( '', $remembered->of( self::KIT ), 'a visitor signed out' );
		self::assertSame( array( self::USER ), $last->asked, 'and nothing is asked for them' );
	}

	public function test_a_customer_with_no_saved_build_has_no_width(): void {
		self::assertSame( '', $this->remembered->of( self::KIT ) );
	}

	public function test_a_kit_the_shop_does_not_have_brings_no_width(): void {
		$this->saved( 102 );
		self::assertSame( '', $this->remembered->of( 999 ) );
	}

	public function test_a_deck_this_kit_does_not_offer_brings_no_width(): void {
		$this->saved( 999 );
		self::assertSame( '', $this->remembered->of( self::KIT ) );
	}
}
