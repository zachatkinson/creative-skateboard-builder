<?php
/**
 * Filling: Fill to edges keeps the graphic where the shopper put it, moved only as far as it must be to cover.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Covering;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Filling;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Decks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * #423 (D-4229; spec: The editor (A2)): Fill to edges centred the graphic every time, and the shopper dragged it back.
 * #443 (D-4290): it still set the narrowest width that covers, so it shrank a graphic made larger and centred one as
 * narrow as the deck across.
 */
final class FillingTest extends TestCase {

	/**
	 * Fill to edges leaves a graphic that already covers the bleed as it is, and makes one that doesn't only as much
	 * larger as it must be, about its own middle, where the shopper put it (#443, D-4290). On the usual deck the bleed
	 * reaches 107,950 µm to each rail and 409,575 µm to each tip, so a graphic unturned covers when its half width is
	 * 107,950 past its middle across and its half height 409,575 past its middle along. Until 1.16.0 it was set to the
	 * narrowest width that covers centred, which shrank a graphic made larger and, with art as narrow as the deck's shape,
	 * brought it back to the middle across (#423's rule, D-4229).
	 *
	 * @return array<string, array{ArtSize, Placement, Placement}>
	 */
	public static function fills(): array {
		// Cowork's art (#443): 2,400 by 9,600 px, about the deck's shape.
		$deck_shaped = new ArtSize( 2400, 9600 );
		return array(
			// 119 % of the deck's width, ⅜″ right and ⅜″ toward the tail: it covers, with 16,732 µm to spare across.
			'deck-shaped, already covering, kept as it is'  => array( $deck_shaped, new Placement( 9525, 9525, 249365, 0 ), new Placement( 9525, 9525, 249365, 0 ) ),
			// 94 %, ½″ right and ⅜″ toward the tail: it grows to 2 × (107,950 + 12,700) wide and stays where it was.
			'deck-shaped, off centre across, grown in place' => array( $deck_shaped, new Placement( 12700, 9525, 196977, 0 ), new Placement( 12700, 9525, 241300, 0 ) ),
			'deck-shaped, left of centre, grown in place'   => array( $deck_shaped, new Placement( -12700, -9525, 196977, 0 ), new Placement( -12700, -9525, 241300, 0 ) ),
			// Square art fills by the length: off centre along, it grows to 2 × (409,575 + 2,000).
			'square, off centre along, grown in place'      => array( new ArtSize( 1000, 1000 ), new Placement( 100000, -2000, 819150, 0 ), new Placement( 100000, -2000, 823150, 0 ) ),
			'square, centred, the narrowest that covers'    => array( new ArtSize( 1000, 1000 ), new Placement( 0, 0, 50800, 0 ), new Placement( 0, 0, 819150, 0 ) ),
			'square, already covering, kept as it is'       => array( new ArtSize( 1000, 1000 ), new Placement( 300000, 9000, 1000000, 0 ), new Placement( 300000, 9000, 1000000, 0 ) ),
			// Art six times as wide as high stops at the widest a graphic prints at, four deck lengths, 541,867 µm high:
			// short of the tips, it is brought back to the middle along, and kept where it was across, where it has room.
			'too wide to cover, at the widest, brought back' => array( new ArtSize( 6000, 1000 ), new Placement( 50000, 100000, 50800, 0 ), new Placement( 50000, 0, 3251200, 0 ) ),
			// Sent far to the right, it would cover only at 4,015,900 µm: at the widest it is brought back across, to half
			// the widest less the bleed's reach to the rail, and kept where it was along.
			'far right, at the widest, brought back across' => array( new ArtSize( 1000, 1000 ), new Placement( 1900000, 0, 50800, 0 ), new Placement( 1517650, 0, 3251200, 0 ) ),
			// Turned 30°, tall art covers by its width: twice the bleed's reach along its turned side, 258,762.5 µm, and its
			// middle's offset that way, 20,000 cos 30° + 30,000 sin 30°, 582,166.02 µm rounded up.
			'tall, turned 30°, grown in place'             => array( new ArtSize( 1000, 5000 ), new Placement( 20000, 30000, 50800, 30 ), new Placement( 20000, 30000, 582167, 30 ) ),
			// Turned a quarter, a turn sent past a circle read within one, by its own sides.
			'turned a quarter, grown in place'              => array( new ArtSize( 1000, 1000 ), new Placement( 1000, 2000, 50800, 450 ), new Placement( 1000, 2000, 823150, 90 ) ),
		);
	}

	/**
	 * @param ArtSize   $art    The graphic.
	 * @param Placement $was    Where it was.
	 * @param Placement $filled Where Fill to edges puts it.
	 */
	#[DataProvider( 'fills' )]
	public function test_fill_leaves_a_covering_graphic_as_it_is_and_grows_one_that_does_not_in_place( ArtSize $art, Placement $was, Placement $filled ): void {
		self::assertEquals( $filled, Filling::from( Decks::usual(), $art, $was ) );
		if ( $filled->width < Placement::WIDEST * Decks::LENGTH ) {
			self::assertSame( array(), Covering::bare( Decks::usual(), $art, $filled ), 'covers' );
		}
	}

	/**
	 * Cowork's two rows (#443), as the editor asks for Fill to edges: 119 % of the deck's width, ⅜″ right and ⅜″ toward
	 * the tail, came back at 103 % and centred across, and 94 %, ½″ right, came back at 103 % and centred across too.
	 */
	public function test_fill_to_edges_keeps_a_covering_graphic_and_grows_another_where_the_shopper_put_it(): void {
		$art      = new ArtSize( 2400, 9600 );
		$covering = new Placement( 9525, 9525, 249365, 0 );
		self::assertEquals( $covering, Frame::Fill->placed( Decks::usual(), $art, $covering ), '119 %, covering: kept as it is' );
		self::assertEquals( new Placement( 12700, 9525, 241300, 0 ), Frame::Fill->placed( Decks::usual(), $art, new Placement( 12700, 9525, 196977, 0 ) ), '94 %: grown where it was' );
	}

	/**
	 * The walk's first break before the slack, pinned: rounded to whole micrometres, the middle was a micrometre past its
	 * range, and a second fill moved it. Within the slack it is kept as it is.
	 */
	public function test_a_filled_graphic_rounded_past_its_range_is_kept_again_as_it_is(): void {
		$art    = new ArtSize( 1523, 4857 );
		$filled = new Placement( -5993, -5825, 260051, 3 );
		self::assertEquals( $filled, Filling::from( Decks::usual(), $art, $filled ) );
	}

	/**
	 * Pinned for CI's mutation run, which leaves the seeded walk out (`--exclude-group=invariant`): a square turned 241°
	 * sent far off the deck, which covers only past the widest, stops there and is brought back along both its turned
	 * sides; and the slack reached on each side, kept as covering, where the limit is half a micrometre past a whole one,
	 * so a middle 1.5 µm past it is on whole micrometres.
	 */
	public function test_a_turned_graphic_at_the_widest_is_brought_back_along_its_sides_and_the_slack_is_a_bound_reached(): void {
		self::assertEquals( new Placement( 840401, -1312655, 3251200, 241 ), Filling::from( Decks::usual(), new ArtSize( 1000, 1000 ), new Placement( 1900000, -1900000, 50800, 241 ) ), 'turned, at the widest, brought back' );
		$tall   = new ArtSize( 1000, 5000 );
		$across = new Placement( 7052, 0, 230001, 0 );
		$along  = new Placement( 0, 165429, 230001, 0 );
		self::assertEquals( $across, Filling::from( Decks::usual(), $tall, $across ), 'across, at the slack' );
		self::assertEquals( $along, Filling::from( Decks::usual(), $tall, $along ), 'along, at the slack' );
	}

	/**
	 * Fill to edges from any placement the server keeps (#443, D-4290): a seeded walk (Mt19937, seed 443) over art 1 to
	 * 9,000 px a side, every turn, any width from the narrowest to the widest and any middle, each kept by the overlap
	 * rule first, on the usual deck. A graphic that covers is kept as it is; otherwise it is never made smaller, under the
	 * widest it covers where it was, and only as large as it must be, so a little narrower in the same place it no longer
	 * covers; and a filled graphic filled again stays as it is. #423's fill, which set the narrowest width that covers
	 * centred, passes none of the first three. In the group `invariant` (D-059); the cases above are the ones the domain's
	 * path coverage and Infection read.
	 */
	#[Group( 'invariant' )]
	public function test_fill_never_shrinks_covers_in_place_grows_no_more_than_it_must_and_is_kept_again(): void {
		$deck   = Decks::usual();
		$widest = Placement::WIDEST * $deck->length;
		$random = new Randomizer( new Mt19937( 443 ) );
		for ( $walk = 0; $walk < 5000; ++$walk ) {
			$art    = new ArtSize( $random->getInt( 1, 9000 ), $random->getInt( 1, 9000 ) );
			$sent   = new Placement( $random->getInt( -2000000, 2000000 ), $random->getInt( -2000000, 2000000 ), $random->getInt( 6350, $widest ), $random->getInt( 0, 359 ) );
			$was    = Covering::kept( $deck, $art, $sent );
			$filled = Filling::from( $deck, $art, $was );
			$said   = "seed 443, walk {$walk}: {$art->width} by {$art->height}, from {$was->written()} to {$filled->written()}";
			self::assertSame( $was->turn, $filled->turn, $said . ': turn kept' );
			self::assertGreaterThanOrEqual( $was->width, $filled->width, $said . ': never smaller' );
			if ( array() === Covering::bare( $deck, $art, $was ) ) {
				self::assertEquals( $was, $filled, $said . ': covering, kept as it is' );
			}
			if ( $filled->width < $widest ) {
				self::assertSame( array(), Covering::bare( $deck, $art, $filled ), $said . ': covers' );
				self::assertSame( array( $was->x, $was->y ), array( $filled->x, $filled->y ), $said . ': where it was' );
				if ( $filled->width > $was->width ) {
					$less = new Placement( $filled->x, $filled->y, $filled->width - (int) ceil( 5 * max( 1, $art->width / $art->height ) ), $filled->turn );
					self::assertNotSame( array(), Covering::bare( $deck, $art, $less ), $said . ': no larger than it must be' );
				}
			}
			self::assertEquals( $filled, Filling::from( $deck, $art, $filled ), $said . ': kept again' );
		}
	}
}
