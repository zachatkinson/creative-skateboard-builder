<?php
/**
 * BuildDrawings.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Port\ComposedLayers;
use CreativeBranding\SkateboardBuilder\Service\BuildDrawings;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeComposedLayers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-C-5 (D-3335): what a build's pictures hold, each use's drawing with each part's layer as the
 * filter answers, is its own job, apart from asking for pictures, drawing their files and the folder's upkeep.
 */
#[CoversClass( BuildDrawings::class )]
final class BuildDrawingsTest extends TestCase {

	private const int KIT = 77;

	private const array STREET = array(
		SlotKey::DECK     => 101,
		SlotKey::TRUCKS   => 139,
		SlotKey::WHEELS   => 301,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	public function test_a_valid_build_has_a_drawing_for_each_use_and_each_layer_as_the_filter_answers(): void {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$images              = new InMemoryLayerImages();
		$images->attachments = array( 101 => 10, 301 => 30 );
		$images->images      = array(
			10 => new ImageFacts( 'image/png', 420, 1626, true ),
			30 => new ImageFacts( 'image/png', 130, 216, true ),
		);
		$answers                                       = new FakeComposedLayers();
		$answers->answers[301][ ComposedPictures::SHARE ] = ComposedLayers::LEFT_OUT;
		$drawings                                      = new BuildDrawings( $kits, new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() ), new LayerArtwork( $images, new InMemoryLayerRenditions() ), $answers );
		$drawn                                         = $drawings->of( self::KIT, self::STREET );
		self::assertSame( array_keys( ComposedPictures::CANVASES ), array_keys( $drawn ) );
		$attachments = static fn( string $use ): array => array_values( array_unique( array_map( static fn( $placement ): int => $placement->attachment, $drawn[ $use ]->placements ) ) );
		self::assertSame( array( 10, 30 ), $attachments( ComposedPictures::CART ) );
		self::assertSame( array( 10 ), $attachments( ComposedPictures::SHARE ), 'the wheels left out of the card' );
		self::assertSame( array(), $drawings->of( self::KIT, array( SlotKey::DECK => 101 ) + self::STREET + array( 'nope' => 1 ) ), 'a pick of a slot the kit has not' );
		self::assertSame( array(), $drawings->of( 99, self::STREET ), 'a kit there is none of' );
	}
}
