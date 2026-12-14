<?php
/**
 * The builder on the shop's kit, as the builder's unit tests share it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Renditions;
use CreativeBranding\SkateboardBuilder\Front\Builder;
use CreativeBranding\SkateboardBuilder\Front\BuilderView;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\Delivery;
use CreativeBranding\SkateboardBuilder\Front\PageRenderer;
use CreativeBranding\SkateboardBuilder\Front\ShippingWords;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeShippingZones;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * The builder the unit tests of each piece of it share (D-3466): the shop's kit in memory, its layer images
 * and renditions, and the builder put together on them as the page puts it together, with the helpers that show a
 * build and write its address.
 */
abstract class BuilderTestCase extends TestCase {

	protected InMemoryLayerImages $layers;

	protected InMemoryLayerRenditions $renditions;

	protected const int KIT = 77;

	protected const string BASE = 'https://shop.test/kit/';

	protected const array STREET = array(
		SlotKey::DECK     => 101,
		SlotKey::TRUCKS   => 139,
		SlotKey::WHEELS   => 301,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	protected InMemoryKits $kits;

	protected function setUp(): void {
		$this->layers     = new InMemoryLayerImages();
		$this->renditions = new InMemoryLayerRenditions();
		$this->kits = new InMemoryKits();
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
	}

	protected function tearDown(): void {
		unset( $GLOBALS['cbuild_test_filters'] );
	}

	protected function builder(): Builder {
		return new Builder(
			new BuildState( $this->kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new \CreativeBranding\SkateboardBuilder\Service\ShopFit() ),
			( new StateAnswer( new InMemoryPartCards(), new FakeMoney(), new Delivery( $this->kits, new FakeShippingZones(), new ShippingWords( new FakeMoney() ) ), new PageRenderer() ) )->withArtwork( new LayerArtwork( $this->layers, $this->renditions ) ),
			new BuilderView()
		);
	}

	/**
	 * @return array{state: State, answer: array<string, mixed>, view: array<string, mixed>}
	 */
	protected function show( BuildLink $link, string $base = self::BASE ): array {
		$shown = $this->builder()->show( self::KIT, $link, $base );
		self::assertNotNull( $shown );
		return $shown;
	}

	/**
	 * @param array<string, string> $query The build's part of the query.
	 */
	protected static function url( array $query, string $base = self::BASE ): string {
		return $base . '?' . http_build_query( array( 'cbuild' => $query ) );
	}

	/**
	 * A build's part of the query as the hidden fields of a form.
	 *
	 * @param array<string, string> $query The build's part of the query.
	 * @return list<array{name: string, value: string}>
	 */
	protected static function fields( array $query ): array {
		$fields = array();
		foreach ( $query as $key => $value ) {
			$fields[] = array(
				'name'  => 'cbuild[' . $key . ']',
				'value' => $value,
			);
		}
		return $fields;
	}

	/**
	 * A preset whose wheels the shop has sold out of; Street is all in stock.
	 */
	protected const array PARK = array( SlotKey::DECK => 103, SlotKey::TRUCKS => 149, SlotKey::WHEELS => 302 ) + self::STREET;

	/**
	 * The kit's two ready builds, Street and Park; Park's wheels are sold out unless it is to be whole.
	 *
	 * @param bool $whole Whether Park's wheels are in stock, so its tile is shown (#104).
	 */
	protected function presets( bool $whole = false ): void {
		$parts = Shop::parts();
		if ( ! $whole ) {
			$parts[ SlotKey::WHEELS ] = array_map( static fn( Part $part ): Part => 302 === $part->id ? Shop::priced( $part, $part->price, false, 0 ) : $part, $parts[ SlotKey::WHEELS ] );
		}
		$this->kits->add(
			self::KIT,
			Shop::kit(
				presets: array(
					array(
						'name'        => 'Street',
						'description' => 'For ledges and stairs.',
						'picks'       => self::STREET,
					),
					array(
						'name'  => 'Park',
						'picks' => self::PARK,
					),
				)
			),
			$parts
		);
	}

	/**
	 * The deck, the grip and the hardware with layer images, the deck's renditions made.
	 */
	protected function topArt(): void {
		$this->layers->attachments = array(
			101 => 11,
			701 => 71,
			601 => 61,
		);
		$this->layers->images      = array(
			11 => new ImageFacts( 'image/png', 420, 1626, true ),
			71 => new ImageFacts( 'image/png', 51, 1626, true ),
			61 => new ImageFacts( 'image/png', 40, 40, true ),
		);
		$this->renditions->make( 11, Renditions::drawn( SlotKey::DECK, Shop::parts()[ SlotKey::DECK ][0]->specs, 420, 1626 ) );
	}

	/**
	 * The shop's parts with wheels sold with their bearings, 304, and a build of them.
	 *
	 * @return array<string, int>
	 */
	protected function withBearings(): array {
		$parts                      = Shop::parts();
		$parts[ SlotKey::WHEELS ][] = Shop::priced( Parts::of( array( 'wheel_diameter' => '52', 'set_size' => 4, 'bearings_included' => true ), 304 ), 4500 );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		return array( SlotKey::DECK => 101, SlotKey::TRUCKS => 139, SlotKey::WHEELS => 304, SlotKey::HARDWARE => 601, SlotKey::GRIP => 701 );
	}
}
