<?php
/**
 * A ready build's share card: its title, its description, its address and its picture.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\BuildName;
use CreativeBranding\SkateboardBuilder\Front\ShareCard;
use CreativeBranding\SkateboardBuilder\Port\ComposedLayers;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Service\State;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeComposedLayers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerImages;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryLayerRenditions;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPictureFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2140): what the share card says, decided with no WordPress (spec: Share card, D-216). ShareCardTest in
 * the integration suite reads the tags the page prints from it.
 */
final class ShareCardTest extends TestCase {

	private const int KIT = 77;

	private const string BASE = 'https://shop.test/kit/';

	private const array PICKS = array(
		SlotKey::DECK     => 103,
		SlotKey::TRUCKS   => 149,
		SlotKey::WHEELS   => 302,
		SlotKey::BEARINGS => 501,
		SlotKey::HARDWARE => 601,
		SlotKey::GRIP     => 701,
	);

	private InMemoryKits $kits;

	private InMemoryPictureFiles $files;

	private FakeComposedLayers $layers;

	private InMemoryPartCards $cards;

	protected function setUp(): void {
		$this->kits   = new InMemoryKits();
		$this->files  = new InMemoryPictureFiles();
		$this->layers = new FakeComposedLayers();
		$this->cards  = new InMemoryPartCards();
		$this->stock( array( SlotKey::DECK => 'acme', SlotKey::TRUCKS => 'indy' ) );
	}

	/**
	 * The usual kit, its parts of each slot given these brands.
	 *
	 * @param array<string, string> $brands The brand by slot.
	 */
	private function stock( array $brands ): void {
		$parts = array();
		foreach ( Shop::parts() as $slot => $list ) {
			$parts[ $slot ] = array_map( static fn( Part $part ): Part => new Part( $part->id, $brands[ $slot ] ?? '', $part->specs, $part->price, $part->inStock ), $list );
		}
		$this->kits->add( self::KIT, Shop::kit(), $parts );
	}

	private function state( array $picks = self::PICKS ): State {
		$state = ( Answers::buildState( $this->kits ) )->of( self::KIT, $picks );
		self::assertNotNull( $state );
		return $state;
	}

	private function pictures(): ComposedPictures {
		$images              = new InMemoryLayerImages();
		$images->attachments = array( 103 => 10, 302 => 30 );
		$images->images      = array(
			10 => new ImageFacts( 'image/png', 420, 1626, true ),
			30 => new ImageFacts( 'image/png', 130, 216, true ),
		);
		$built = Answers::buildState( $this->kits );
		return ( new ComposedPictures( $this->kits, $built, new LayerArtwork( $images, new InMemoryLayerRenditions() ), $this->files, new FakeQueue(), new FakeClock(), new FakeLogger() ) )->withLayers( $this->layers );
	}

	private function card(): ShareCard {
		return new ShareCard( $this->pictures(), $this->cards );
	}

	/**
	 * The picture's part of the state's answer, its deck's photo among its items and its layers.
	 *
	 * @param array<string, mixed> $items  An item, merged into the deck's photo.
	 * @param list<mixed>          $layers The layers.
	 * @return array<string, mixed>
	 */
	private static function answer( array $items = array(), array $layers = array() ): array {
		return array(
			'total'   => array( 'total' => array( 'text' => '$150.00' ) ),
			'picture' => array(
				'items'  => array(
					array(
						'slot'  => SlotKey::WHEELS,
						'photo' => true,
						'image' => array( 'src' => 'https://shop.test/wheels.jpg' ),
					),
					$items + array(
						'slot'  => SlotKey::DECK,
						'photo' => true,
						'image' => array(
							'src'    => 'https://shop.test/deck.jpg?ver=2',
							'width'  => 300,
							'height' => 1200,
						),
					),
				),
				'layers' => $layers,
			),
		);
	}

	/**
	 * A card's picture, the card there.
	 *
	 * @param array<string, mixed>|null $card The card.
	 */
	private static function image( ?array $card ): mixed {
		self::assertNotNull( $card );
		self::assertArrayHasKey( 'image', $card );
		return $card['image'];
	}

	public function test_a_ready_build_is_named_by_its_brands_and_sizes_and_said_by_its_total(): void {
		$link = new BuildLink( self::PICKS, null, SlotKey::WHEELS );
		$card = $this->card()->of( $this->state(), self::answer(), $link, self::BASE );
		self::assertNotNull( $card );
		self::assertSame( '8.5″ complete: Acme, Indy 8.5″ and Part 302', $card['title'] );
		self::assertSame( 'Total: $150.00', $card['description'] );
		self::assertStringStartsWith( self::BASE . '?cbuild%5Bdeck%5D=103&cbuild%5Btrucks%5D=149', $card['url'] );
		self::assertStringContainsString( 'cbuild%5Bstep%5D=review', $card['url'], 'at the review, whatever step it was shared from' );
		self::assertStringNotContainsString( '[', $card['url'] );
		self::assertStringNotContainsString( ']', $card['url'] );
		self::assertSame( array( array( 'acme', 'indy' ) ), $this->cards->brandsAsked, 'each brand once, as a list' );
		self::assertSame( array( array( 302 ) ), $this->cards->asked, 'a card asked for the part with no brand alone' );
	}

	public function test_the_address_is_encoded_whole_its_base_too_and_each_brand_is_asked_for_once(): void {
		$this->stock( array( SlotKey::DECK => 'acme', SlotKey::TRUCKS => 'acme' ) );
		$card = $this->card()->of( $this->state(), self::answer(), new BuildLink( self::PICKS ), 'https://shop.test/kit/?lang[x]=fr' );
		self::assertStringStartsWith( 'https://shop.test/kit/?lang%5Bx%5D=fr&cbuild%5Bdeck%5D=103', (string) ( $card['url'] ?? '' ) );
		self::assertSame( array( array( 'acme' ) ), $this->cards->brandsAsked );
	}

	public function test_a_build_not_ready_has_no_card_and_a_total_unsaid_says_nothing(): void {
		$picks = self::PICKS;
		unset( $picks[ SlotKey::WHEELS ] );
		self::assertNull( $this->card()->of( $this->state( $picks ), self::answer(), new BuildLink( $picks ), self::BASE ) );
		$card = $this->card()->of( $this->state(), array( 'picture' => array() ), new BuildLink( self::PICKS ), self::BASE );
		self::assertSame( '', $card['description'] ?? null );
		self::assertNull( self::image( $card ), 'nor any picture' );
	}

	public function test_a_title_names_only_the_parts_there_and_asks_no_card_or_brand_it_does_not_need(): void {
		$this->stock( array( SlotKey::DECK => 'acme', SlotKey::TRUCKS => 'indy', SlotKey::WHEELS => 'bones' ) );
		$counted = $this->state()->counted();
		self::assertSame( '8.5″ complete: Acme, Indy 8.5″ and Bones 54 mm', str_replace( "\u{a0}", ' ', $this->card()->title( $counted ) ) );
		self::assertSame( array(), $this->cards->asked, 'every part named by its brand' );
		unset( $counted[ SlotKey::DECK ], $counted[ SlotKey::TRUCKS ] );
		self::assertSame( 'Complete: Bones 54 mm', str_replace( "\u{a0}", ' ', $this->card()->title( $counted ) ), 'no deck: no width, and the trucks left out' );

		$this->stock( array() );
		$this->cards->brandsAsked = array();
		$this->cards->missing     = array( 149 );
		self::assertSame( '8.5″ complete: Part 103 and Part 302', $this->card()->title( $this->state()->counted() ), 'no brands: each card\'s name, a part with none left out' );
		self::assertSame( array(), $this->cards->brandsAsked, 'no brand asked for' );
	}

	// The 1.14.0 whole read's FRT-208: the name is BuildName's, and ShareCard's title(), kept for 1.13.0, asks it.
	public function test_the_name_is_build_names_and_the_card_only_asks_it(): void {
		$this->stock( array( SlotKey::DECK => 'acme', SlotKey::TRUCKS => 'indy', SlotKey::WHEELS => 'bones' ) );
		$counted = $this->state()->counted();
		self::assertSame( '8.5″ complete: Acme, Indy 8.5″ and Bones 54 mm', str_replace( "\u{a0}", ' ', ( new BuildName( $this->cards ) )->title( $counted ) ) );
		self::assertSame( ( new BuildName( $this->cards ) )->title( $counted ), $this->card()->title( $counted ) );
		self::assertStringNotContainsString( 'NameWords', SourceCode::code( 'src/Front/ShareCard.php' ), 'the card names nothing itself' );
	}

	public function test_a_title_names_a_part_whose_brand_has_no_name_by_its_card(): void {
		$this->stock( array( SlotKey::DECK => 'gone', SlotKey::TRUCKS => 'indy' ) );
		self::assertSame( '8.5″ complete: Part 103, Indy 8.5″ and Part 302', $this->card()->title( $this->state()->counted() ) );
		self::assertSame( array( array( 103, 302 ) ), $this->cards->asked );
	}

	public function test_the_picture_is_the_builds_own_once_it_is_made(): void {
		$state = $this->state();
		self::assertGreaterThan( 0, $this->pictures()->compose( self::KIT, self::PICKS ) );
		$card = $this->card()->of( $state, self::answer(), new BuildLink( self::PICKS ), self::BASE );
		self::assertSame( array( 'https://example.com/pictures/', 1200, 630, 'image/webp' ), array( substr( (string) ( $card['image']['src'] ?? '' ), 0, 29 ), $card['image']['width'] ?? null, $card['image']['height'] ?? null, $card['image']['type'] ?? null ) );
		self::assertFalse( $card['waiting'] ?? null, 'nothing to wait for' );
	}

	public function test_until_then_the_decks_photo_stands_in_and_the_card_waits_where_it_can_be_drawn(): void {
		$card = $this->card()->of( $this->state(), self::answer(), new BuildLink( self::PICKS ), self::BASE );
		self::assertSame(
			array(
				'src'    => 'https://shop.test/deck.jpg?ver=2',
				'width'  => 300,
				'height' => 1200,
				'type'   => 'image/jpeg',
			),
			$card['image'] ?? null
		);
		self::assertTrue( $card['waiting'] ?? null );
		$this->files->library = null;
		self::assertFalse( $this->card()->of( $this->state(), self::answer(), new BuildLink( self::PICKS ), self::BASE )['waiting'] ?? null, 'a host that cannot draw it waits for nothing' );
	}

	public function test_a_deck_photo_stands_in_only_where_the_picture_shows_the_deck_as_it_is(): void {
		$link = new BuildLink( self::PICKS );
		$none = $this->card()->of( $this->state(), self::answer( array( 'photo' => false ) ), $link, self::BASE );
		self::assertNull( self::image( $none ), 'the deck drawn, not its photo, among the items' );
		$layer = $this->card()->of(
			$this->state(),
			self::answer(
				array( 'photo' => false ),
				array(
					array(
						'slot'  => SlotKey::GRIP,
						'image' => array( 'src' => 'https://shop.test/grip.png' ),
					),
					array(
						'slot'  => SlotKey::DECK,
						'image' => array(
							'src'    => 'https://shop.test/deck-layer.svg',
							'width'  => '420',
							'height' => 1626,
						),
					),
				)
			),
			$link,
			self::BASE
		);
		self::assertSame(
			array(
				'src'    => 'https://shop.test/deck-layer.svg',
				'width'  => 420,
				'height' => 1626,
				'type'   => '',
			),
			$layer['image'] ?? null,
			'a layer is the deck as it is, of a type WordPress does not know'
		);
		$blank = $this->card()->of( $this->state(), self::answer( array( 'image' => array( 'src' => '' ) ) ), $link, self::BASE );
		self::assertNull( self::image( $blank ), 'a photo with no address' );

		$this->layers->answers[103][ ComposedPictures::SHARE ] = ComposedLayers::BLURRED;
		$blurred = $this->card()->of( $this->state(), self::answer(), $link, self::BASE );
		self::assertNull( self::image( $blurred ), 'a deck another plugin blurs has no stand-in' );
		self::assertTrue( $blurred['waiting'] ?? null );
	}
}
