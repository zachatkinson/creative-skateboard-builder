<?php
/**
 * PlaceWords.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Words\PlaceWords;
use CreativeBranding\SkateboardBuilder\Words\PlainNumber;
use PHPUnit\Framework\TestCase;

/**
 * #411 (D-4101; spec: The editor (A2)): each completed move, scale or turn says where the graphic is now, its width as
 * a share of the deck's, its turn and its middle's offset from the deck's, to the nearest eighth of an inch, the arrow
 * keys' step. The deck is 8 in wide.
 */
final class PlaceWordsTest extends TestCase {

	private const int EIGHTH = 3175;

	public function test_a_centred_graphic_says_its_share_and_turn_and_that_it_is_centred(): void {
		$deck = new DeckSize( 203200, 812800, array() );
		self::assertSame( 'Your graphic is 100 % of the deck\'s width, not turned. It is centred on the deck.', PlaceWords::of( new Placement( 0, 0, 203200, 0 ), $deck ) );
		// Under half an eighth either way is said as centred; the share rounds half up.
		self::assertSame( 'Your graphic is 51 % of the deck\'s width, turned 90° clockwise. It is centred on the deck.', PlaceWords::of( new Placement( 1587, -1587, 102616, 90 ), $deck ) );
	}

	public function test_an_offset_graphic_says_how_far_and_which_way_on_each_axis(): void {
		$deck = new DeckSize( 203200, 812800, array() );
		self::assertSame(
			'Your graphic is 25 % of the deck\'s width, turned 15° clockwise. It is ⅛″ left of centre. It is 1¼″ toward the nose.',
			PlaceWords::of( new Placement( -self::EIGHTH, -10 * self::EIGHTH, 50900, 15 ), $deck )
		);
		self::assertSame(
			'Your graphic is 50 % of the deck\'s width, not turned. It is 2″ right of centre. It is centred along the deck.',
			PlaceWords::of( new Placement( 16 * self::EIGHTH + 1000, 0, 101600, 0 ), $deck )
		);
		self::assertSame(
			'Your graphic is 50 % of the deck\'s width, not turned. It is centred across the deck. It is ½″ toward the tail.',
			PlaceWords::of( new Placement( 0, 4 * self::EIGHTH - 1500, 101600, 0 ), $deck )
		);
	}

	public function test_an_eighth_either_way_is_said_as_an_eighth(): void {
		$deck = new DeckSize( 203200, 812800, array() );
		self::assertStringEndsWith( 'It is ⅛″ right of centre. It is ⅛″ toward the tail.', PlaceWords::of( new Placement( self::EIGHTH - 1587, self::EIGHTH + 1587, 101600, 0 ), $deck ) );
		self::assertStringEndsWith( 'It is ⅛″ left of centre. It is ⅛″ toward the nose.', PlaceWords::of( new Placement( -1588, -self::EIGHTH, 101600, 0 ), $deck ) );
		self::assertStringEndsWith( 'It is centred across the deck. It is ⅛″ toward the nose.', PlaceWords::of( new Placement( -1587, -1588, 101600, 0 ), $deck ) );
	}

	public function test_a_deck_with_no_width_is_not_divided_by(): void {
		// Against a deck of one micrometre: 1/4 in is 635,000 % of it.
		self::assertStringStartsWith( 'Your graphic is ' . PlainNumber::of( 635000 ) . "\u{00A0}% ", PlaceWords::of( new Placement( 0, 0, 6350, 0 ), new DeckSize( 0, 0, array() ) ) );
	}
}
