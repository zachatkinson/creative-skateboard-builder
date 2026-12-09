<?php
/**
 * A saved build keeps the shopper's own graphic.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Saved\KeptBuild;
use CreativeBranding\SkateboardBuilder\Domain\Saved\SavedArt;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\GraphicRemoval;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Service\SavedBuilds;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingUuids;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphics;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPlacedArts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySavedBuilds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;

/**
 * Zach's answer to the spec review's S6 (7 Dec, D-2150): a saved build keeps the graphic placed on its deck.
 */
final class SavedBuildArtTest extends TestCase {

	private const int KIT = 900;

	private const int ANA = 7;

	private const string TOKEN = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

	private const array PICKS = array(
		SlotKey::DECK     => 103,
		SlotKey::TRUCKS   => 149,
		SlotKey::WHEELS   => 302,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	private InMemorySavedBuilds $store;

	private InMemoryPlacedArts $placed;

	private SavedBuilds $plain;

	private SavedBuilds $saved;

	protected function setUp(): void {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$graphics           = new InMemoryGraphics();
		$graphics->offering = array( self::KIT );
		$graphics->asking   = GraphicOwner::signedIn( self::ANA );
		$graphics->records[ self::TOKEN ] = new Graphic( self::TOKEN, GraphicOwner::signedIn( self::ANA )->key, GraphicType::Png, 2550, 9600, 1000, new DateTimeImmutable( '2026-12-06', new DateTimeZone( 'UTC' ) ), 0 );
		$this->placed = new InMemoryPlacedArts();
		$this->store  = new InMemorySavedBuilds();
		$states       = new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() );
		$this->plain  = new SavedBuilds( $this->store, $states, new CountingUuids(), new FakeClock(), new FakeLogger(), new FakeMoney(), $kits );
		$this->saved  = $this->plain->withArt( new ArtPlacing( $states, new OwnGraphics( $graphics, $graphics, $graphics, new GraphicRemoval( $graphics, $graphics, new FakeLogger() ) ), $graphics, $this->placed ) );
	}

	public function test_a_build_saved_with_a_graphic_placed_keeps_it(): void {
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,150000,0' );
		$uuid = $this->saved->save( self::ANA, self::KIT, self::PICKS, true, 'Mine' )['uuid'];
		self::assertEquals( new SavedArt( self::TOKEN, '0,0,150000,0' ), $this->saved->find( self::ANA, $uuid )?->art );
		self::assertNull( $this->plain->find( self::ANA, $uuid )?->with( self::KIT, self::PICKS, true, 'x', new DateTimeImmutable(), null, null )->art, 'none asked for, none kept' );
	}

	public function test_saved_again_it_keeps_what_the_deck_shows_now(): void {
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,150000,0' );
		$uuid = $this->saved->save( self::ANA, self::KIT, self::PICKS, true, 'Mine' )['uuid'];

		self::assertSame( SavedBuilds::UPDATED, $this->plain->save( self::ANA, self::KIT, self::PICKS, true, '', $uuid )['code'] );
		self::assertNotNull( $this->saved->find( self::ANA, $uuid )?->art, 'saved where the editor is not wired, the build keeps its graphic' );
		self::assertTrue( $this->saved->rename( self::ANA, $uuid, 'Renamed' ) );
		self::assertNotNull( $this->saved->find( self::ANA, $uuid )?->art, 'a rename keeps it' );

		$this->placed->forget( self::KIT );
		$this->saved->save( self::ANA, self::KIT, self::PICKS, true, '', $uuid );
		self::assertNull( $this->saved->find( self::ANA, $uuid )?->art, 'the graphic taken off, it is saved with none' );
	}

	public function test_a_build_saved_with_none_placed_keeps_none(): void {
		$uuid = $this->saved->save( self::ANA, self::KIT, self::PICKS, true, 'Mine' )['uuid'];
		self::assertNull( $this->saved->find( self::ANA, $uuid )?->art );
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,150000,0' );
		$uuid = $this->plain->save( self::ANA, self::KIT, self::PICKS, true, 'Plain' )['uuid'];
		self::assertNull( $this->plain->find( self::ANA, $uuid )?->art, 'the builds withArt() came from keep none: they are left as they were' );
	}

	public function test_the_kept_build_and_its_undo_copy_carry_the_graphic(): void {
		$this->placed->keep( self::KIT, self::TOKEN, '0,0,150000,0' );
		$build = $this->saved->find( self::ANA, $this->saved->save( self::ANA, self::KIT, self::PICKS, true, 'Mine' )['uuid'] );
		self::assertNotNull( $build );
		$kept = KeptBuild::write( $build );
		self::assertSame(
			array(
				'token' => self::TOKEN,
				'at'    => '0,0,150000,0',
			),
			$kept['art']
		);
		self::assertEquals( $build, KeptBuild::read( $kept ) );
	}
}
