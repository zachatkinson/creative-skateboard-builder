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
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Front\SavedGraphicLine;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\GraphicUntil;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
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

	// #299 (D-2738): a copy given the graphic's line says until when the build's graphic is kept; the view before says
	// it is saved with the build, as 1.9.0's did.
	public function test_a_copy_given_the_graphics_line_says_until_when_it_is_kept(): void {
		$graphics                    = new InMemoryGraphics();
		$graphics->asking            = GraphicOwner::signedIn( 7 );
		$token                       = str_repeat( 'a', 32 );
		$graphics->records[ $token ] = new Graphic( $token, GraphicOwner::signedIn( 7 )->key, GraphicType::Png, 10, 10, 10, new DateTimeImmutable( '2026-12-06T12:00:00Z' ), 0 );
		$line                        = new SavedGraphicLine( new GraphicUntil( new OwnGraphics( $graphics, $graphics, $graphics, new GraphicRemoval( $graphics, $graphics, new FakeLogger() ) ), $graphics, $graphics ) );
		$at                          = new DateTimeImmutable( '2026-11-01' );
		$build                       = new SavedBuild( self::UUID, 7, self::KIT, self::COMPLETE, true, '', $at, $at, null, new SavedArt( $token, '0,0,215900,0' ) );
		$view                        = $this->view();
		$kept                        = $view->withKept( $line );
		$photo                       = static fn(): string => '';
		self::assertNotSame( $view, $kept );
		self::assertSame( GraphicWords::saved(), $view->entry( $build, null, '', $photo )['graphic'], 'the view before left as it was' );
		self::assertSame( $line->row( new SavedArt( $token, '0,0,215900,0' ) ), $kept->entry( $build, null, '', $photo )['graphic'] );
		self::assertNotSame( GraphicWords::saved(), $kept->entry( $build, null, '', $photo )['graphic'] );
	}

	// The release audit's ALL-D-1 (D-2978): the page's graphics are read together, and each row is drawn from that one
	// read: what it says and whether the graphic is the build's picture, as a build read by itself has them.
	public function test_a_page_of_builds_reads_their_graphics_together_and_each_row_says_what_one_alone_says(): void {
		$graphics         = new InMemoryGraphics();
		$graphics->asking = GraphicOwner::signedIn( 7 );
		$tokens           = array( str_repeat( 'a', 32 ), str_repeat( 'b', 32 ), str_repeat( 'c', 32 ) );
		foreach ( array( 0, 9 ) as $at => $order ) {
			$graphics->records[ $tokens[ $at ] ] = new Graphic( $tokens[ $at ], GraphicOwner::signedIn( 7 )->key, GraphicType::Png, 10, 10, 10, new DateTimeImmutable( '2026-12-06T12:00:00Z' ), $order );
		}
		$graphics->orders = array( 9 => null );
		$own              = new OwnGraphics( $graphics, $graphics, $graphics, new GraphicRemoval( $graphics, $graphics, new FakeLogger() ) );
		$alone            = new GraphicUntil( $own, $graphics, $graphics );
		$line             = new SavedGraphicLine( $alone, new \CreativeBranding\SkateboardBuilder\Service\GraphicsUntil( $graphics, $graphics, $own, $graphics, $graphics ) );
		$at               = new DateTimeImmutable( '2026-11-01' );
		$builds           = array( self::build() );
		foreach ( $tokens as $token ) {
			$builds[] = new SavedBuild( self::UUID, 7, self::KIT, self::COMPLETE, true, '', $at, $at, null, new SavedArt( $token, '0,0,215900,0' ) );
		}
		$photo = static fn(): string => '';
		$view  = $this->view()->withGraphics( $own )->withKept( $line );
		$page  = $view->withPage( $builds );
		self::assertNotSame( $view, $page );
		self::assertSame( array( array( 9 ) ), $graphics->orderReads, 'the page\'s orders read once' );
		$rows = array();
		foreach ( $builds as $build ) {
			$rows[] = $page->entry( $build, null, '', $photo );
			self::assertSame( $view->entry( $build, null, '', $photo ), end( $rows ), 'as the build read by itself' );
		}
		self::assertSame( array( '', 'Your graphic is kept until December 13, 2026 unless you order this build.', GraphicWords::saved(), 'The shop no longer keeps this build\'s graphic. Open the build to upload it again.' ), array_column( $rows, 'graphic' ) );
		self::assertStringContainsString( '/graphics/' . $tokens[0], (string) $rows[1]['picture'], 'the graphic kept is the build\'s picture' );
		self::assertStringContainsString( '/graphics/' . $tokens[1], (string) $rows[2]['picture'] );
		self::assertNull( $rows[3]['picture'], 'one that is gone is not' );

		// Nothing of the page is asked again as its rows are drawn.
		$reads = count( $graphics->orderReads );
		$graphics->records = array();
		self::assertSame( $rows[1], $page->entry( $builds[1], null, '', $photo ), 'from the page\'s one read' );
		self::assertCount( $reads, $graphics->orderReads );
		$other = new SavedBuild( self::UUID, 7, self::KIT, self::COMPLETE, true, '', $at, $at, null, new SavedArt( str_repeat( 'd', 32 ), '0,0,215900,0' ) );
		self::assertSame( 'The shop no longer keeps this build\'s graphic. Open the build to upload it again.', $page->entry( $other, null, '', $photo )['graphic'], 'a build not of the page is read by itself' );
	}

	public function test_a_page_with_no_graphic_or_a_view_with_no_line_reads_nothing(): void {
		$graphics         = new InMemoryGraphics();
		$graphics->asking = GraphicOwner::signedIn( 7 );
		$own              = new OwnGraphics( $graphics, $graphics, $graphics, new GraphicRemoval( $graphics, $graphics, new FakeLogger() ) );
		$line             = new SavedGraphicLine( new GraphicUntil( $own, $graphics, $graphics ) );
		$at               = new DateTimeImmutable( '2026-11-01' );
		$token            = str_repeat( 'a', 32 );
		$with             = new SavedBuild( self::UUID, 7, self::KIT, self::COMPLETE, true, '', $at, $at, null, new SavedArt( $token, '0,0,215900,0' ) );
		$view             = $this->view();
		self::assertSame( $view, $view->withPage( array( $with ) ), 'no line to say of a graphic' );
		$kept = $view->withKept( $line );
		self::assertSame( $kept, $kept->withPage( array( self::build() ) ), 'no build with a graphic' );
		// A line with no reader of a page asks each alone, to the same answers; a view with no graphics shows no picture.
		$graphics->records[ $token ] = new Graphic( $token, GraphicOwner::signedIn( 7 )->key, GraphicType::Png, 10, 10, 10, new DateTimeImmutable( '2026-12-06T12:00:00Z' ), 0 );
		$page                        = $kept->withPage( array( $with ) );
		$row                         = $page->entry( $with, null, '', static fn(): string => '' );
		self::assertSame( 'Your graphic is kept until December 13, 2026 unless you order this build.', $row['graphic'] );
		self::assertNull( $row['picture'], 'the view was given no graphics to show' );
		self::assertSame( SavedGraphicLine::said( null ), GraphicWords::saved() );
	}
}
