<?php
/**
 * My builds' view: where a saved build opens, and its name.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Front\BuilderPlace;
use CreativeBranding\SkateboardBuilder\Front\MyBuildsView;
use CreativeBranding\SkateboardBuilder\Front\ShareCard;
use CreativeBranding\SkateboardBuilder\Port\ProductMeta;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeBuilderPosts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPictureFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): what My builds' view decides with no WordPress. Its rows read WooCommerce's dates and products, and
 * SavedBuildsPageTest draws them in wp-env.
 */
final class MyBuildsViewTest extends TestCase {

	private const int KIT = 900;

	private const string UUID = 'a0000000-0000-4000-8000-000000000001';

	private const array COMPLETE = array(
		SlotKey::DECK     => 103,
		SlotKey::TRUCKS   => 149,
		SlotKey::WHEELS   => 302,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	private InMemoryKits $kits;

	private FakeMoney $pricing;

	protected function setUp(): void {
		$this->kits    = new InMemoryKits();
		$this->pricing = new FakeMoney();
		$this->kits->add( self::KIT, self::kit( 20 ), Shop::parts() );
	}

	/**
	 * The usual kit, whose layout names this Builder page.
	 */
	private static function kit( int $page ): Kit {
		return Kit::fromDocuments(
			KitDocuments::slots(),
			KitDocuments::rules(),
			KitDocuments::presets(),
			KitDocuments::assembly(),
			null,
			null,
			array(
				'schema_version' => 1,
				'builder_page'   => $page,
			)
		);
	}

	private function view(): MyBuildsView {
		$state    = new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), $this->pricing, new ShopFit() );
		$pictures = new ComposedPictures( $this->kits, $state, new LayerArtwork( new InMemoryLayerImages(), new InMemoryLayerRenditions() ), new InMemoryPictureFiles(), new FakeQueue(), new FakeClock(), new FakeLogger() );
		$saved    = new SavedBuilds( new InMemorySavedBuilds(), $state, new CountingUuids(), new FakeClock(), new FakeLogger(), new FakeMoney(), $this->kits );
		return new MyBuildsView( $saved, $state, $this->kits, new FakeMoney(), new ShareCard( $pictures, new InMemoryPartCards() ), $pictures );
	}

	private static function build( string $name = '', bool $assembly = true, array $picks = self::COMPLETE ): SavedBuild {
		$at = new DateTimeImmutable( '2026-11-01' );
		return new SavedBuild( self::UUID, 7, self::KIT, $picks, $assembly, $name, $at, $at );
	}

	private function address(): BuilderAddress {
		$kits = $this->kits;
		$page = array(
			'blockName'   => 'creative-skateboard-builder/builder',
			'attrs'       => array( 'kit' => self::KIT ),
			'innerBlocks' => array(),
		);
		return new BuilderAddress( static fn(): InMemoryKits => $kits, new BuilderPlace( new FakeBuilderPosts( array( 20 => array( $page ) ), array( self::KIT ), array( 20 ) ) ) );
	}

	public function test_a_saved_build_opens_at_its_review_on_its_kits_page_with_its_picks_and_its_uuid(): void {
		$query = '&cbuild%5Bdeck%5D=103&cbuild%5Btrucks%5D=149&cbuild%5Bwheels%5D=302&cbuild%5Bbearings%5D=501&cbuild%5Bhardware%5D=601&cbuild%5Bgrip%5D=701&cbuild%5Bstep%5D=review&cbuild%5Bassembly%5D=1&cbuild%5B_saved%5D=' . self::UUID . '&cbuild_saved=' . self::UUID;
		self::assertSame( 'https://shop.test/?p=900' . $query, $this->view()->open( self::build() ) );
		self::assertSame( 'https://shop.test/?p=20' . $query, $this->view()->withAddress( $this->address() )->open( self::build() ), 'on the Builder page the kit chose' );
		self::assertStringContainsString( 'cbuild%5Bassembly%5D=0', (string) $this->view()->open( self::build( '', false ) ) );

		$this->kits->hidden[] = self::KIT;
		self::assertNull( $this->view()->open( self::build() ), 'a kit no visitor may see' );
		unset( $this->kits->kits[ self::KIT ] );
		$this->kits->hidden = array();
		self::assertNull( $this->view()->open( self::build() ), 'a kit gone' );
	}

	public function test_the_views_given_an_address_or_the_meta_are_copies(): void {
		$view = $this->view();
		self::assertNotSame( $view, $view->withAddress( $this->address() ) );
		self::assertStringStartsWith( 'https://shop.test/?p=900&', (string) $view->open( self::build() ), 'the view left as it was' );
		$meta = new class() implements ProductMeta {
			public function prime( int ...$products ): void {}

			public function primeWithParents( int ...$products ): void {}
		};
		self::assertNotSame( $view, $view->withMeta( $meta ) );
		self::assertStringStartsWith( 'https://shop.test/?p=20&', (string) $view->withAddress( $this->address() )->withMeta( $meta )->open( self::build() ), 'the address kept' );
	}

	public function test_a_build_is_named_by_its_own_name_or_its_parts_or_as_a_saved_build(): void {
		self::assertSame( 'Street', $this->view()->name( self::build( 'Street' ) ) );
		self::assertSame( '8.5″ complete: Part 103, Independent 8.5″ and Part 302', $this->view()->name( self::build() ) );
		self::assertSame( 'Street', $this->view()->named( self::build( 'Street' ), null ) );
		self::assertSame( 'A saved build', $this->view()->named( self::build(), null ) );
		$this->pricing->decimals = 99;
		self::assertSame( 'A saved build', $this->view()->name( self::build() ), 'a build that cannot be priced' );
	}
}
