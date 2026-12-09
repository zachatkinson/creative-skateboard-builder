<?php
/**
 * Which picture a kit's line shows in the cart.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cart;

use CreativeBranding\SkateboardBuilder\Cart\CartPicture;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Port\ComposedLayers;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\BuildState;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\ShopFit;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeComposedLayers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPictureFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): the composed picture once it is made, the deck's photo until then where it is drawn as it is, and
 * nothing for a line of no kit or a build with no deck.
 */
#[CoversClass( CartPicture::class )]
final class CartPictureTest extends TestCase {

	private const int KIT = 77;

	private const array STREET = array(
		SlotKey::DECK     => 101,
		SlotKey::TRUCKS   => 139,
		SlotKey::WHEELS   => 301,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	private ComposedPictures $pictures;

	private FakeComposedLayers $answers;

	protected function setUp(): void {
		$kits = new InMemoryKits();
		$kits->add( self::KIT, Shop::kit(), Shop::parts() );
		$layers              = new InMemoryLayerImages();
		$layers->attachments = array(
			101 => 10,
			301 => 30,
		);
		$layers->images      = array(
			10 => new ImageFacts( 'image/png', 420, 1626, true ),
			30 => new ImageFacts( 'image/png', 130, 216, true ),
		);
		$files               = new InMemoryPictureFiles();
		$this->answers       = new FakeComposedLayers();
		$this->pictures      = ( new ComposedPictures( $kits, new BuildState( $kits, new InMemoryShopSettings(), new FakeLogger(), new FakeMoney(), new ShopFit() ), new LayerArtwork( $layers, new InMemoryLayerRenditions() ), $files, new FakeQueue(), new FakeClock(), new FakeLogger() ) )->withLayers( $this->answers, $files );
	}

	/**
	 * A kit's line.
	 *
	 * @param array<string, int> $picks Its build's picks.
	 * @return array<string, mixed>
	 */
	private static function line( array $picks = self::STREET ): array {
		return array( Options::CART_BUILD => ( new Build( 'b-1', self::KIT, $picks, array_map( static fn(): int => 1, $picks ), true ) )->toArray() );
	}

	/**
	 * The line's picture.
	 *
	 * @param mixed $line The cart line.
	 * @return array{src: string|null, deck: int}|null
	 */
	private function of( mixed $line ): ?array {
		return CartPicture::of( $line, fn(): ComposedPictures => $this->pictures );
	}

	public function test_the_decks_photo_stands_in_until_the_picture_is_made_then_the_picture(): void {
		self::assertSame(
			array(
				'src'  => null,
				'deck' => 101,
			),
			$this->of( self::line() )
		);
		$this->pictures->compose( self::KIT, self::STREET );
		$src = $this->pictures->url( self::KIT, self::STREET, ComposedPictures::CART );
		self::assertNotNull( $src );
		self::assertSame(
			array(
				'src'  => $src,
				'deck' => 0,
			),
			$this->of( self::line() )
		);
	}

	public function test_a_deck_another_plugin_blurs_or_leaves_out_has_no_photo_in_its_place(): void {
		$this->answers->answers = array( 101 => array( ComposedPictures::CART => ComposedLayers::BLURRED ) );
		self::assertSame( 0, $this->of( self::line() )['deck'] ?? null );
	}

	public function test_a_line_of_no_kit_or_a_build_with_no_deck_has_no_picture_and_builds_no_service(): void {
		self::assertNull( CartPicture::of( array( 'data' => 'box' ), static fn(): ComposedPictures => self::fail( 'built for a line of no kit' ) ) );
		self::assertNull( CartPicture::of( 'line', static fn(): ComposedPictures => self::fail( 'built for what is no line' ) ) );
		self::assertNull( CartPicture::of( self::line( array( SlotKey::WHEELS => 301 ) ), static fn(): ComposedPictures => self::fail( 'built for a build with no deck' ) ) );
	}

	public function test_the_picture_is_the_classic_carts_thumbnail_and_the_store_apis_image(): void {
		self::assertSame(
			'<img src="https://shop.test/p.webp?a=1&#038;b=2" width="480" height="480" alt="Street &amp; co" class="attachment-woocommerce_thumbnail cbuild-cart-picture" loading="lazy" decoding="async" />',
			CartPicture::img( 'https://shop.test/p.webp?a=1&b=2', 'Street & co' )
		);
		self::assertSame(
			array(
				'id'        => 5,
				'src'       => 'full.png',
				'thumbnail' => 'small.png',
				'srcset'    => 'full.png 1x',
				'sizes'     => '100vw',
				'name'      => 'Deck photo',
				'alt'       => 'Street',
			),
			get_object_vars( CartPicture::image( 5, 'full.png', 'small.png', 'full.png 1x', '100vw', 'Deck photo', 'Street' ) )
		);
	}
}
