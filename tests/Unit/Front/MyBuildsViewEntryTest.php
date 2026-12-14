<?php
/**
 * One row of My builds, from its build's state.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedBuild;
use CreativeBranding\SkateboardBuilder\Front\MyBuildsView;
use CreativeBranding\SkateboardBuilder\Front\ShareCard;
use CreativeBranding\SkateboardBuilder\Port\ComposedLayers;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\SavedBuildCheck;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeComposedLayers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Words\GraphicWords;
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
 * TEST-1 (D-2141): a ready build's row has its picture once it is made, its deck's photo until then where it is drawn
 * as it is, and its total; one that is not ready has neither picture nor total.
 */
final class MyBuildsViewEntryTest extends TestCase {

	private const int KIT = 900;

	private const array COMPLETE = array(
		SlotKey::DECK     => 103,
		SlotKey::TRUCKS   => 149,
		SlotKey::WHEELS   => 302,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	private ComposedPictures $pictures;

	private FakeComposedLayers $answers;

	private MyBuildsView $view;

	private SavedBuildCheck $check;

	protected function setUp(): void {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$layers              = new InMemoryLayerImages();
		$layers->attachments = array(
			103 => 10,
			302 => 30,
		);
		$layers->images      = array(
			10 => new ImageFacts( 'image/png', 420, 1626, true ),
			30 => new ImageFacts( 'image/png', 130, 216, true ),
		);
		$files               = new InMemoryPictureFiles();
		$state               = new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() );
		$this->answers       = new FakeComposedLayers();
		$this->pictures      = ( new ComposedPictures( $kits, $state, new LayerArtwork( $layers, new InMemoryLayerRenditions() ), $files, new FakeQueue(), new FakeClock(), new FakeLogger() ) )->withLayers( $this->answers, $files );
		$saved               = new SavedBuilds( new InMemorySavedBuilds(), $state, new CountingUuids(), new FakeClock(), new FakeLogger(), new FakeMoney(), $kits );
		$this->view          = new MyBuildsView( $saved, $state, $kits, new FakeMoney(), new ShareCard( $this->pictures, new InMemoryPartCards() ), $this->pictures );
		$this->check         = new SavedBuildCheck( $state, new FakeMoney() );
	}

	/**
	 * A saved build.
	 *
	 * @param array<string, int> $picks Its picks.
	 */
	private static function build( array $picks = self::COMPLETE, string $name = 'Street' ): SavedBuild {
		$at = new DateTimeImmutable( '2026-11-01' );
		return new SavedBuild( 'a0000000-0000-4000-8000-000000000001', 7, self::KIT, $picks, true, $name, $at, $at );
	}

	/**
	 * The build's row.
	 *
	 * @return array<string, mixed>
	 */
	private function entry( SavedBuild $build, ?State $state ): array {
		return $this->view->entry( $build, $state, '1 November 2026', static fn( int $deck ): string => '<img deck=' . $deck . '>' );
	}

	public function test_a_ready_builds_row_has_its_decks_photo_until_its_picture_is_made_then_the_picture(): void {
		$build = self::build();
		$state = $this->check->priced( self::KIT, $build->picks, true );
		self::assertNotNull( $state );
		$row = $this->entry( $build, $state );
		self::assertSame(
			array(
				'uuid'    => $build->uuid,
				'name'    => 'Street',
				'picture' => null,
				'photo'   => '<img deck=103>',
				'total'   => ( new FakeMoney() )->text( $state->quote->total, 2 ),
				'ready'   => true,
				'saved'   => '1 November 2026',
				'open'    => $this->view->open( $build ),
				'graphic' => '',
			),
			$row
		);
		self::assertNotSame( '', $row['total'] );
		$this->pictures->compose( self::KIT, self::COMPLETE );
		$row = $this->entry( $build, $state );
		self::assertSame( $this->pictures->url( self::KIT, self::COMPLETE, ComposedPictures::CART ), $row['picture'] );
		self::assertNotNull( $row['picture'] );
		self::assertSame( '', $row['photo'] );
	}

	// The walkthrough's D-8 (the 1.9.0 audit, D-2268): a row says the build keeps the shopper's own graphic, which
	// opening it puts back, so two saves of the same parts are told apart.
	public function test_a_build_that_keeps_a_graphic_says_so(): void {
		$at    = new DateTimeImmutable( '2026-11-01' );
		$plain = self::build();
		$art   = new SavedBuild( $plain->uuid, 7, self::KIT, self::COMPLETE, true, 'Street', $at, $at, null, new SavedArt( str_repeat( 'a', 32 ), '0,0,150000,0' ) );
		self::assertSame( '', $this->entry( $plain, null )['graphic'] );
		self::assertSame( GraphicWords::saved(), $this->entry( $art, null )['graphic'] );
	}

	// #288: My builds' thumbnail of a build that keeps the shopper's own graphic was the deck's photo. It is the
	// graphic's display copy (D-2297), as the builder's picture draws it; a graphic the shop no longer keeps, or another
	// shopper's, leaves the build's picture or its deck's photo, as before.
	public function test_a_build_that_keeps_a_graphic_shows_it_in_place_of_its_picture(): void {
		$token              = str_repeat( 'c', 32 );
		$graphics           = new InMemoryGraphics();
		$graphics->asking   = GraphicOwner::signedIn( 7 );
		$graphics->add( new Graphic( $token, GraphicOwner::signedIn( 7 )->key, GraphicType::Png, 2400, 9600, 5, new DateTimeImmutable( '@1800000000' ), 0 ) );
		$graphics->add( new Graphic( str_repeat( 'd', 32 ), GraphicOwner::signedIn( 8 )->key, GraphicType::Png, 2400, 9600, 5, new DateTimeImmutable( '@1800000000' ), 0 ) );
		$view  = $this->view->withGraphics( new OwnGraphics( $graphics, $graphics, $graphics, new GraphicRemoval( $graphics, $graphics, new FakeLogger() ) ) );
		$at    = new DateTimeImmutable( '2026-11-01' );
		$photo = static fn( int $deck ): string => '<img deck=' . $deck . '>';
		$kept  = static fn( string $kept ): SavedBuild => new SavedBuild( 'a0000000-0000-4000-8000-000000000001', 7, self::KIT, self::COMPLETE, true, 'Street', $at, $at, null, new SavedArt( $kept, '0,0,150000,0' ) );
		$row   = $view->entry( $kept( $token ), null, '1 November 2026', $photo );
		self::assertSame( array( 'https://shop.test/wp-json/cbuild/v1/graphics/' . $token . '?size=view&nonce=nonce-cbuild_graphic_read_' . $token, '' ), array( $row['picture'], $row['photo'] ) );
		self::assertSame( GraphicWords::saved(), $row['graphic'] );
		foreach ( array( str_repeat( 'e', 32 ) => 'gone', str_repeat( 'd', 32 ) => 'another shopper\'s' ) as $other => $why ) {
			$row = $view->entry( $kept( $other ), null, '1 November 2026', $photo );
			self::assertSame( array( null, '<img deck=103>' ), array( $row['picture'], $row['photo'] ), $why );
		}
		$row = $this->view->entry( $kept( $token ), null, '1 November 2026', $photo );
		self::assertSame( array( null, '<img deck=103>' ), array( $row['picture'], $row['photo'] ), 'a view an earlier release\'s container built has no graphics to read' );
		// A ready build whose picture is made shows the graphic still, not the picture without it.
		$state = $this->check->priced( self::KIT, self::COMPLETE, true );
		self::assertNotNull( $state );
		$this->pictures->compose( self::KIT, self::COMPLETE );
		$row = $view->entry( $kept( $token ), $state, '1 November 2026', $photo );
		self::assertTrue( $row['ready'] );
		self::assertSame( 'https://shop.test/wp-json/cbuild/v1/graphics/' . $token . '?size=view&nonce=nonce-cbuild_graphic_read_' . $token, $row['picture'] );
	}

	public function test_a_deck_drawn_otherwise_or_no_deck_has_no_photo(): void {
		$build                  = self::build();
		$state                  = $this->check->priced( self::KIT, $build->picks, true );
		$this->answers->answers = array( 103 => array( ComposedPictures::CART => ComposedLayers::BLURRED ) );
		self::assertSame( array( null, '' ), array_values( array_intersect_key( $this->entry( $build, $state ), array_flip( array( 'picture', 'photo' ) ) ) ) );
		$this->answers->answers = array();
		$wheels                 = self::build( array( SlotKey::WHEELS => 302 ), '' );
		self::assertSame( '', $this->entry( $wheels, null )['photo'] );
		self::assertSame( '', $this->entry( self::build( array( SlotKey::DECK => 0 ), '' ), null )['photo'], 'no deck\'s ID' );
		self::assertSame( '<img deck=1>', $this->entry( self::build( array( SlotKey::DECK => 1 ), '' ), null )['photo'], 'the first ID' );
	}

	public function test_a_build_that_does_not_read_or_is_not_ready_has_no_picture_or_total_but_its_decks_photo(): void {
		$build = self::build( array( SlotKey::DECK => 103 ), '' );
		$state = $this->check->priced( self::KIT, $build->picks, true );
		self::assertNotNull( $state );
		self::assertFalse( $state->ready() );
		$row = $this->entry( $build, $state );
		self::assertSame( array( null, '<img deck=103>', '', false ), array( $row['picture'], $row['photo'], $row['total'], $row['ready'] ) );
		self::assertNotSame( 'A saved build', $row['name'], 'named for its parts' );
		$row = $this->entry( $build, null );
		self::assertSame( array( null, '<img deck=103>', '', false, 'A saved build' ), array( $row['picture'], $row['photo'], $row['total'], $row['ready'], $row['name'] ) );
	}
}
