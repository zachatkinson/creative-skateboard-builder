<?php
/**
 * PlaceWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Framing;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Words\PlaceWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
use PHPUnit\Framework\TestCase;

/**
 * #411 (D-4101; spec: The editor (A2)): each completed move, scale or turn says where the graphic is now, its width as
 * a share of the deck's, its turn and its middle's offset from the deck's, to the nearest eighth of an inch, the arrow
 * keys' step. The deck is 8 in wide. The share is of what the graphic covers across the deck at its turn, its turned
 * box, as Fit to deck and Fill to edges measure it (W1 of the M24 walkthrough). The square art turns to the same width.
 */
final class PlaceWordsTest extends TestCase {

	private const int EIGHTH = 3175;

	/**
	 * A square graphic: its turned box is as wide at a quarter turn as unturned.
	 */
	private const array SQUARE = array( 3000, 3000 );

	public function test_a_centred_graphic_says_its_share_and_turn_and_that_it_is_centred(): void {
		$deck = new DeckSize( 203200, 812800, array() );
		self::assertSame( 'Your graphic is 100 % of the deck\'s width, not turned. It is centred on the deck.', PlaceWords::of( new Placement( 0, 0, 203200, 0 ), $deck, new ArtSize( ...self::SQUARE ) ) );
		// Under half an eighth either way is said as centred; the share rounds half up.
		self::assertSame( 'Your graphic is 51 % of the deck\'s width, turned 90° clockwise. It is centred on the deck.', PlaceWords::of( new Placement( 1587, -1587, 102616, 90 ), $deck, new ArtSize( ...self::SQUARE ) ) );
	}

	public function test_an_offset_graphic_says_how_far_and_which_way_on_each_axis(): void {
		$deck = new DeckSize( 203200, 812800, array() );
		self::assertSame(
			'Your graphic is 31 % of the deck\'s width, turned 15° clockwise. It is ⅛″ left of centre. It is 1¼″ toward the nose.',
			PlaceWords::of( new Placement( -self::EIGHTH, -10 * self::EIGHTH, 50900, 15 ), $deck, new ArtSize( ...self::SQUARE ) )
		);
		self::assertSame(
			'Your graphic is 50 % of the deck\'s width, not turned. It is 2″ right of centre. It is centred along the deck.',
			PlaceWords::of( new Placement( 16 * self::EIGHTH + 1000, 0, 101600, 0 ), $deck, new ArtSize( ...self::SQUARE ) )
		);
		self::assertSame(
			'Your graphic is 50 % of the deck\'s width, not turned. It is centred across the deck. It is ½″ toward the tail.',
			PlaceWords::of( new Placement( 0, 4 * self::EIGHTH - 1500, 101600, 0 ), $deck, new ArtSize( ...self::SQUARE ) )
		);
	}

	public function test_an_eighth_either_way_is_said_as_an_eighth(): void {
		$deck = new DeckSize( 203200, 812800, array() );
		self::assertStringEndsWith( 'It is ⅛″ right of centre. It is ⅛″ toward the tail.', PlaceWords::of( new Placement( self::EIGHTH - 1587, self::EIGHTH + 1587, 101600, 0 ), $deck, new ArtSize( ...self::SQUARE ) ) );
		self::assertStringEndsWith( 'It is ⅛″ left of centre. It is ⅛″ toward the nose.', PlaceWords::of( new Placement( -1588, -self::EIGHTH, 101600, 0 ), $deck, new ArtSize( ...self::SQUARE ) ) );
		self::assertStringEndsWith( 'It is centred across the deck. It is ⅛″ toward the nose.', PlaceWords::of( new Placement( -1587, -1588, 101600, 0 ), $deck, new ArtSize( ...self::SQUARE ) ) );
	}

	public function test_a_deck_with_no_width_is_not_divided_by(): void {
		// Against a deck of one micrometre: 1/4 in is 635,000 % of it.
		self::assertStringStartsWith( 'Your graphic is ' . PlainNumber::of( 635000 ) . "\u{00A0}% ", PlaceWords::of( new Placement( 0, 0, 6350, 0 ), new DeckSize( 0, 0, array() ), new ArtSize( ...self::SQUARE ) ) );
	}

	/**
	 * A landscape graphic, 3 by 2, 4 in wide, at each turn: unturned and half turned it covers its width across, a
	 * quarter turn either way its height, and between them its turned box.
	 *
	 * @return array<string, array{int, string}>
	 */
	public static function turns(): array {
		return array(
			'not turned'    => array( 0, '50' ),
			'15°'           => array( 15, '57' ),
			'quarter turn'  => array( 90, '33' ),
			'half turn'     => array( 180, '50' ),
			'three quarter' => array( 270, '33' ),
		);
	}

	#[\PHPUnit\Framework\Attributes\DataProvider( 'turns' )]
	public function test_the_share_is_of_what_the_turned_graphic_covers_across_the_deck( int $turn, string $share ): void {
		$deck = new DeckSize( 203200, 812800, array() );
		self::assertStringStartsWith( "Your graphic is {$share}\u{00A0}% of the deck's width,", PlaceWords::of( new Placement( 0, 0, 101600, $turn ), $deck, new ArtSize( 3000, 2000 ) ) );
	}

	public function test_fit_to_deck_turned_a_quarter_is_said_as_the_deck_s_whole_width_and_fill_as_past_it(): void {
		// The walkthrough's W1: turned right, Fit to deck spans the deck and was said as 70 %; Fill to edges as 397 %.
		$deck = new DeckSize( 203200, 812800, array() );
		$art  = new ArtSize( 3000, 2000 );
		self::assertStringStartsWith( "Your graphic is 100\u{00A0}% of the deck's width, turned 90° clockwise.", PlaceWords::of( Framing::fit( $deck, $art, 90 ), $deck, $art ) );
		// Filled, it covers the bleed's length along, so its 2 in of height for every 3 of length hang past both rails.
		self::assertStringStartsWith( "Your graphic is 269\u{00A0}% of the deck's width, turned 90° clockwise.", PlaceWords::of( Framing::fill( $deck, $art, 90 ), $deck, $art ) );
		self::assertStringStartsWith( "Your graphic is 100\u{00A0}% of the deck's width, not turned.", PlaceWords::of( Framing::fit( $deck, $art, 0 ), $deck, $art ) );
	}
}
