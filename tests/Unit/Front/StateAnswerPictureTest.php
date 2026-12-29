<?php
/**
 * The state route's answer: the picture of the build and the board each deck carries.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\ImageFacts;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Renditions;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Service\LayerArtwork;
use CreativeBranding\SkateboardBuilder\Tests\Support\Answers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartCards;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartLooks;
use CreativeBranding\SkateboardBuilder\Tests\Support\StateAnswerFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, The picture: the box, the board and the top as the answer describes them.
 */
final class StateAnswerPictureTest extends TestCase {

	use StateAnswerFixture;

	public function test_the_picture_shows_what_is_in_the_box_each_part_labelled_and_says_the_build_in_a_sentence(): void {
		$blank = $this->answer();
		self::assertSame(
			array(
				'items'       => array(),
				'description' => 'Nothing is chosen yet.',
				'width'       => 0,
				'height'      => 0,
				'layers'      => array(),
				'top'         => array(),
			),
			$blank['picture']
		);

		$answer = $this->answer( Shop::COMPLETE, SlotKey::WHEELS );
		self::assertSame(
			array(
				'slot'  => SlotKey::DECK,
				'part'  => 103,
				'label' => 'Deck: 8.5″',
				'size'  => '8.5″',
				'name'  => 'Part 103',
				'image' => InMemoryPartCards::card( 103 )['image'],
				'photo' => true,
				'large' => InMemoryPartCards::card( 103 )['large'],
				'drawn' => false,
			),
			$answer['picture']['items'][0]
		);
		self::assertSame( 'Trucks: Independent, 8.5″', $answer['picture']['items'][1]['label'] );
		self::assertSame( '', $answer['picture']['items'][3]['size'], 'Bearings have no size of their own.' );
		self::assertSame( array_column( $answer['total']['lines'], 'part' ), array_column( $answer['picture']['items'], 'part' ), 'The parts the total counts.' );
		self::assertSame( 'Bearings', $answer['picture']['items'][3]['label'], 'A part with no brand and no size is labelled with its slot.' );
		self::assertStringStartsWith( 'The build so far: Deck: Part 103; Trucks: Part 149; ', $answer['picture']['description'] );
		self::assertStringEndsWith( '; Grip: Part 701.', $answer['picture']['description'] );
	}

	// D-208: an answer that 0.6.0's container builds, in the request that puts 0.7.0's files in its place, has no
	// artwork, and draws the board with each part's labelled photo; the answer the container gives it is not changed.
	public function test_an_answer_built_without_artwork_draws_no_layer_and_keeps_every_part(): void {
		$this->layers->attachments = array( 103 => 13 );
		$this->layers->images      = array( 13 => new ImageFacts( 'image/png', 432, 1626, true ) );
		$picks                     = array( SlotKey::DECK => 103 );
		$without                   = $this->answer( $picks, SlotKey::TRUCKS, artwork: false )['picture'];
		self::assertSame( array(), $without['layers'] );
		self::assertSame( array( SlotKey::DECK => false ), array_slice( array_column( $without['items'], 'drawn', 'slot' ), 0, 1, true ) );
		self::assertSame( array( SlotKey::DECK ), array_column( $this->answer( $picks, SlotKey::TRUCKS )['picture']['layers'], 'slot' ) );
		self::assertSame( $this->answer( $picks, SlotKey::TRUCKS )['picture']['items'][0]['part'], $without['items'][0]['part'] );
	}

	// The slow deck swap (M11, D-308): each deck the step offers carries the board it would draw, alone, so the store can
	// fetch its image the moment the shopper points at the card, before the pick is asked. The same layout as the
	// picture's, so the same file is chosen; a deck with no layer image has none, and no other step carries one.
	public function test_each_deck_on_the_deck_step_carries_the_board_it_would_draw_and_no_other_step_does(): void {
		$this->layers->attachments = array( 103 => 13 );
		$this->layers->images      = array( 13 => new ImageFacts( 'image/png', 432, 1626, true ) );
		$this->renditions->make( 13, Renditions::drawn( SlotKey::DECK, Shop::parts()[ SlotKey::DECK ][2]->specs, 432, 1626 ) );

		$answer = $this->answer( array( SlotKey::DECK => 101 ), SlotKey::DECK );
		$boards = array_column( $answer['options'], 'board', 'id' );
		self::assertNull( $boards[101], 'a deck with no layer image' );
		$board = $boards[103];
		self::assertIsArray( $board );
		self::assertSame( array( 2159000, 8128000 ), array( $board['width'], $board['height'] ), 'an 8.5 in deck, 32 in long, alone' );
		self::assertSame( array( SlotKey::DECK ), array_column( $board['layers'], 'slot' ) );
		$picked = $this->answer( array( SlotKey::DECK => 103 ), SlotKey::TRUCKS )['picture'];
		self::assertSame( $picked['layers'][0]['image'], $board['layers'][0]['image'], 'the image the picture draws once it is picked' );
		self::assertNotSame( array(), $board['layers'][0]['image']['sources'] );

		$trucks = $this->answer( array( SlotKey::DECK => 103 ), SlotKey::TRUCKS );
		self::assertSame( array( null ), array_values( array_unique( array_column( $trucks['options'], 'board' ), SORT_REGULAR ) ), 'the trucks\' cards carry none' );
	}

	// D-308 and F14: each deck card on the shelf carries its board, sold out or not, though the step's list, cut to its
	// filters and its first page, leaves it out; and a card is as it is listed, without the picture's large photo.
	public function test_each_deck_the_shelf_lists_carries_its_board_sold_out_or_not_and_its_card_no_large_photo(): void {
		$parts                    = Shop::parts();
		$parts[ SlotKey::DECK ][] = Shop::priced( Builds::deck( '8.5', 104 ), 7000, false );
		$this->kits->add( self::KIT, Shop::kit(), $parts );
		$this->layers->attachments = array( 103 => 13, 104 => 14 );
		$this->layers->images      = array(
			13 => new ImageFacts( 'image/png', 432, 1626, true ),
			14 => new ImageFacts( 'image/png', 432, 1626, true ),
		);
		$state = ( Answers::buildState( $this->kits, $this->settings, logger: $this->logger, money: $this->money ) )->of( self::KIT, array(), null, SlotKey::DECK );
		self::assertNotNull( $state );
		$facts = new InMemoryPartLooks();
		foreach ( $parts[ SlotKey::DECK ] as $part ) {
			$facts->facts[ $part->id ] = InMemoryPartLooks::plain( $part );
		}
		$answer = ( Answers::state( $this->kits, $this->cards ) )
			->withArtwork( new LayerArtwork( $this->layers, $this->renditions ) )
			->withShelf( Answers::shelf( $facts, $this->cards, $this->settings ) );
		$link   = BuildLink::read(
			array(
				'step'   => 'deck',
				'_width' => '8.5in',
				'_size'  => '9.75in',
			)
		);
		$shown  = $answer->of( $state, $link );
		// A size, not a brand: a brand the shop has no name for is no filter (RR-F-3, D-4217).
		self::assertSame( array(), $shown['options'], 'no deck is of that size: the step\'s list is empty' );
		$cards = array_column( array_column( array( ...$shown['shelf']['looks'], ...$shown['shelf']['sold_out'] ), 'part' ), null, 'id' );
		self::assertSame( array( 103, 104 ), array_keys( $cards ) );
		foreach ( $cards as $id => $card ) {
			self::assertIsArray( $card['board'], 'deck ' . $id );
			self::assertSame( array( SlotKey::DECK ), array_column( $card['board']['layers'], 'slot' ) );
			self::assertArrayHasKey( 'large', InMemoryPartCards::card( $id ) );
			self::assertIsArray( $card['card'] );
			self::assertArrayNotHasKey( 'large', $card['card'], 'the large photo is the picture\'s alone' );
		}
	}

	public function test_the_board_draws_the_parts_with_a_layer_image_and_the_box_keeps_the_rest(): void {
		$this->layers->attachments = array(
			103 => 13,
			149 => 49,
		);
		$this->layers->images      = array(
			13 => new ImageFacts( 'image/png', 432, 1626, true ),
			49 => new ImageFacts( 'image/png', 432, 160, true ),
		);
		$answer = $this->answer(
			array(
				SlotKey::DECK   => 103,
				SlotKey::TRUCKS => 149,
				SlotKey::WHEELS => 302,
			),
			SlotKey::BEARINGS
		);
		$picture = $answer['picture'];
		self::assertSame( array( SlotKey::DECK, SlotKey::TRUCKS, SlotKey::TRUCKS ), array_column( $picture['layers'], 'slot' ), 'the wheels picked have no layer image' );
		self::assertSame( array( 103, 149, 149 ), array_column( $picture['layers'], 'part' ) );
		self::assertSame( array( 2159000, 8128000 ), array( $picture['width'], $picture['height'] ), 'an 8.5 in deck, 32 in long' );
		self::assertSame( 'https://example.com/layer-13.png', $picture['layers'][0]['image']['src'], 'the master until the renditions are made' );
		self::assertSame(
			array( SlotKey::DECK => true, SlotKey::TRUCKS => true ),
			array_slice( array_column( $picture['items'], 'drawn', 'slot' ), 0, 2, true )
		);
		self::assertSame( array(), array_filter( array_slice( array_column( $picture['items'], 'drawn' ), 2 ) ), 'the rest keep their labelled photos' );
		self::assertCount( count( $answer['total']['lines'] ), $picture['items'], 'every part the total counts is still in the box' );
	}

	// Issue #46: the top "from its own layer image's shape", "the grip's layer image becomes a swatch filled into the
	// deck's shape", "bolt heads drawn at the deck's holes"; the composed picture stays the underside.
	public function test_the_top_draws_the_decks_shape_the_grip_over_it_and_the_bolt_heads_and_those_parts_lose_their_labelled_photos(): void {
		$this->layers->attachments = array(
			103 => 13,
			701 => 71,
			601 => 61,
		);
		$this->layers->images      = array(
			13 => new ImageFacts( 'image/png', 432, 1626, true ),
			71 => new ImageFacts( 'image/png', 51, 1626, true ),
			61 => new ImageFacts( 'image/png', 40, 40, true ),
		);
		$picture = $this->answer( Shop::COMPLETE, SlotKey::GRIP )['picture'];

		self::assertSame( array( SlotKey::DECK ), array_column( $picture['layers'], 'slot' ), 'underneath, the deck alone has a layer image: no grip strip' );
		self::assertSame( array( SlotKey::DECK, SlotKey::GRIP, ...array_fill( 0, 8, SlotKey::HARDWARE ) ), array_column( $picture['top'], 'slot' ), 'the wheels have no layer image; the trucks are never on the top' );
		// From 1.1.0 the grip is its whole sheet, the usual 9 by 33 in, centred on the 8.5 by 32 in deck (F18, D-307).
		self::assertSame( array( -63500, -127000, 2286000, 8382000 ), array( $picture['top'][1]['x'], $picture['top'][1]['y'], $picture['top'][1]['width'], $picture['top'][1]['height'] ), 'the grip is its sheet, centred on the deck' );
		self::assertSame( 'https://example.com/layer-71.png', $picture['top'][1]['image']['src'] );
		self::assertSame(
			array( SlotKey::DECK => true, SlotKey::TRUCKS => false, SlotKey::WHEELS => false, SlotKey::BEARINGS => false, SlotKey::HARDWARE => true, SlotKey::GRIP => true ),
			array_column( $picture['items'], 'drawn', 'slot' ),
			'a part either side draws has no labelled photo'
		);
	}

	public function test_a_deck_with_no_layer_image_has_no_top_whatever_the_grip_has(): void {
		$this->layers->attachments = array( 701 => 71 );
		$this->layers->images      = array( 71 => new ImageFacts( 'image/png', 51, 1626, true ) );
		$picture                   = $this->answer( Shop::COMPLETE, SlotKey::GRIP )['picture'];

		self::assertSame( array(), $picture['top'], 'the deck\'s image is the top\'s shape' );
		self::assertSame( array(), array_filter( array_column( $picture['items'], 'drawn' ) ), 'so the grip keeps its labelled photo' );
	}

	public function test_a_part_whose_product_has_gone_is_in_the_box_with_no_name_and_out_of_the_sentence(): void {
		$this->cards->missing = array( 103 );
		$answer               = $this->answer( Shop::COMPLETE, SlotKey::DECK );
		self::assertSame( '', $answer['picture']['items'][0]['name'] );
		self::assertNull( $answer['picture']['items'][0]['image'] );
		self::assertStringStartsWith( 'The build so far: Trucks: Part 149', $answer['picture']['description'] );
	}
}
