<?php
/**
 * Covering: a moved graphic kept where the part of it on the deck reaches the size floor, never its middle held, and
 * the edges of the bleed it leaves bare.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Covering;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SafeEdge;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Decks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * #377 (D-3820, amending D-3172 and D-3299; spec: The editor (A2), The server decides): a graphic need not cover the
 * deck. It is kept at least at the size floor, its shorter side a tenth of the deck's width, and wherever the part of it
 * on the deck reaches the floor along each of its own turned sides; past that it is brought back along that side alone.
 * Its middle is never held, so any part of a large or turned picture can be brought onto the deck (#343's case).
 */
final class CoveringTest extends TestCase {

	/** The owner's poster, about 3,030 by 4,290 px. */
	private static function poster(): ArtSize {
		return new ArtSize( 3030, 4290 );
	}

	/**
	 * The least width a graphic is kept at on the usual deck: its shorter side at 20,955 µm, a tenth of the deck's width.
	 *
	 * @param ArtSize $art The graphic.
	 */
	private static function least( ArtSize $art ): int {
		return Covering::kept( Decks::usual(), $art, new Placement( 0, 0, 1, 0 ) )->width;
	}

	/** #377's poster, the owner's Duckman print's size: 5,976 by 8,496 px, its title band 6 % to 25 % of its height. */
	private static function duckman(): ArtSize {
		return new ArtSize( 5976, 8496 );
	}

	/**
	 * Whether a point of the graphic, as shares of its own width and height from its top left corner, lies on the deck's
	 * cut line once placed and turned.
	 *
	 * @param ArtSize   $art       The graphic.
	 * @param Placement $placement Its placement.
	 * @param float     $across    Across the graphic, 0 to 1.
	 * @param float     $down      Down it, 0 to 1.
	 */
	private static function onDeck( ArtSize $art, Placement $placement, float $across, float $down ): bool {
		$u     = ( $across - 0.5 ) * $placement->width;
		$v     = ( $down - 0.5 ) * $art->height( $placement->width );
		$angle = deg2rad( $placement->turn );
		$x     = $placement->x + $u * cos( $angle ) - $v * sin( $angle );
		$y     = $placement->y + $u * sin( $angle ) + $v * cos( $angle );
		return Decks::usual()->cut()->contains( (int) round( $x ), (int) round( $y ) );
	}

	/**
	 * #343's case under #377 (D-3820): the poster turned a quarter and enlarged, dragged so its title band covers the
	 * deck, its middle far off the deck across; and the same turned three quarters with its title toward the tail. Each is
	 * kept as sent, no jump back, and the title band's middle is on the deck.
	 *
	 * @return iterable<string, array{Placement, float}>
	 */
	public static function titles(): iterable {
		// Turned a quarter, the poster's top is to the right: its title band's middle, 15.5 % down, is 0.345 of its height
		// right of its middle. 1,200,000 wide, it is 1,706,024 high, so a middle 588,578 left puts the band on the
		// deck's middle line, its middle 300,000 toward the nose: the title at the nose.
		yield 'the title at the nose, turned a quarter' => array( new Placement( -588578, -300000, 1200000, 90 ), 0.155 );
		// Turned three quarters, its top is to the left; the band at the tail.
		yield 'the title at the tail, turned three quarters' => array( new Placement( 588578, 300000, 1200000, 270 ), 0.155 );
	}

	/**
	 * The title kept on the deck where it is dragged.
	 *
	 * @param Placement $sent  The placement sent.
	 * @param float     $title How far down the poster its title band's middle is.
	 */
	#[DataProvider( 'titles' )]
	public function test_a_turned_poster_is_kept_where_its_title_is_dragged_onto_the_deck( Placement $sent, float $title ): void {
		$kept = PlacedArt::check( Decks::usual(), self::duckman(), $sent )->placement;
		self::assertEquals( $sent, $kept, 'kept as sent: no jump back' );
		self::assertTrue( self::onDeck( self::duckman(), $kept, 0.5, $title ), 'the title band\'s middle on the deck' );
		self::assertFalse( Decks::usual()->bleed()->contains( $kept->x, $kept->y ), 'its middle off the deck, never held there' );
	}

	public function test_a_small_logo_is_kept_at_the_nose(): void {
		// A square logo twice the size floor, 41,910 µm, its middle on the nose's tip: its half on the deck is the floor.
		$logo = new ArtSize( 400, 400 );
		$sent = new Placement( 0, -406400, 41910, 0 );
		self::assertEquals( $sent, PlacedArt::check( Decks::usual(), $logo, $sent )->placement );
		self::assertTrue( self::onDeck( $logo, $sent, 0.5, 0.75 ), 'its lower part on the deck' );
		// At the floor itself, dragged past the tip, it is kept whole on the deck, its top at the tip.
		self::assertEquals( new Placement( 0, -395923, 20955, 0 ), PlacedArt::check( Decks::usual(), $logo, new Placement( 0, -500000, 20955, 0 ) )->placement );
	}

	public function test_the_size_floor_is_a_tenth_of_the_decks_width_on_the_graphics_shorter_side(): void {
		$deck = Decks::usual();
		// A tenth of 209,550 is 20,955: smaller than that, a graphic is scaled up to it, its middle kept.
		self::assertEquals( new Placement( 0, 0, 20955, 0 ), Covering::kept( $deck, self::duckman(), new Placement( 0, 0, 6350, 0 ) ), 'upright: its width is the shorter side' );
		self::assertEquals( new Placement( 0, 0, 20955, 0 ), Covering::kept( $deck, new ArtSize( 500, 500 ), new Placement( 0, 0, 20954, 0 ) ), 'square' );
		self::assertEquals( new Placement( 0, 0, 20956, 0 ), Covering::kept( $deck, new ArtSize( 500, 500 ), new Placement( 0, 0, 20956, 0 ) ), 'past it, kept' );
		self::assertEquals( new Placement( 0, 0, 41910, 0 ), Covering::kept( $deck, new ArtSize( 2000, 1000 ), new Placement( 0, 0, 6350, 0 ) ), 'twice as wide as high: its height at the floor' );
		self::assertEquals( new Placement( 0, 0, 41931, 0 ), Covering::kept( $deck, new ArtSize( 2001, 1000 ), new Placement( 0, 0, 6350, 0 ) ), 'rounded up, so its height is never under it' );
		self::assertEquals( new Placement( 0, 0, 26943, 0 ), Covering::kept( $deck, new ArtSize( 9, 7 ), new Placement( 0, 0, 6350, 0 ) ), 'up by a seventh\'s remainder of one: 188,595 over 7' );
		self::assertEquals( new Placement( 0, 0, 20955, 0 ), Covering::kept( $deck, new ArtSize( 7, 9 ), new Placement( 0, 0, 6350, 0 ) ), 'upright: its width, the shorter side, at the floor' );
		self::assertEquals( new Placement( 0, 0, 20956, 0 ), Covering::kept( new DeckSize( 209551, 812800, array() ), new ArtSize( 500, 500 ), new Placement( 0, 0, 1, 0 ) ), 'a tenth of the width rounded up' );
		// Never past four lengths of the deck, a sliver at the widest.
		self::assertEquals( new Placement( 0, 0, 3251200, 0 ), Covering::kept( $deck, new ArtSize( 100000, 1 ), new Placement( 0, 0, 6350, 0 ) ) );
		self::assertEquals( new Placement( 0, 0, 3251200, 0 ), Covering::kept( $deck, self::duckman(), new Placement( 0, 0, 9999999, 0 ) ) );
	}

	/**
	 * A square 100,000 µm wide, unturned: its middle may be as far as the cut line reaches that way and 50,000, less the
	 * floor's 20,955: 133,820 across (the rail 104,775) and 435,445 along (the tip 406,400).
	 *
	 * @return iterable<string, array{Placement, Placement}>
	 */
	public static function overlaps(): iterable {
		yield 'in the middle' => array( new Placement( 0, 0, 100000, 0 ), new Placement( 0, 0, 100000, 0 ) );
		yield 'at the rail\'s floor' => array( new Placement( 133820, 0, 100000, 0 ), new Placement( 133820, 0, 100000, 0 ) );
		yield 'a micrometre past it, within the slack' => array( new Placement( 133821, 0, 100000, 0 ), new Placement( 133821, 0, 100000, 0 ) );
		yield 'two micrometres past it, brought back across alone' => array( new Placement( -133822, 12345, 100000, 0 ), new Placement( -133820, 12345, 100000, 0 ) );
		yield 'far past the tip, brought back along alone' => array( new Placement( 50000, 9999999, 100000, 0 ), new Placement( 50000, 435445, 100000, 0 ) );
		yield 'past both, to the corner' => array( new Placement( -9999999, -9999999, 100000, 0 ), new Placement( -133820, -435445, 100000, 0 ) );
		yield 'turned a quarter, as unturned for a square' => array( new Placement( 9999999, 0, 100000, 90 ), new Placement( 133820, 0, 100000, 90 ) );
	}

	/**
	 * A placement kept where the part on the deck reaches the floor, and kept again as it is.
	 *
	 * @param Placement $sent The placement sent.
	 * @param Placement $kept The placement kept.
	 */
	#[DataProvider( 'overlaps' )]
	public function test_a_graphic_may_be_moved_anywhere_the_part_on_the_deck_reaches_the_floor( Placement $sent, Placement $kept ): void {
		self::assertEquals( $kept, Covering::kept( Decks::usual(), new ArtSize( 1000, 1000 ), $sent ) );
		self::assertEquals( $kept, Covering::kept( Decks::usual(), new ArtSize( 1000, 1000 ), $kept ), 'kept again as it is' );
	}

	public function test_a_graphic_turned_45_degrees_is_held_by_its_own_sides_not_by_its_upright_box(): void {
		// Turned 45°, the square's sides run along the deck's diagonals. Sent far down one, it is brought back along it
		// alone, to where the part of it on the deck reaches the floor; held by its upright box, or as the unturned square
		// is, it would stop elsewhere (the 1.14.0 audit's TDOM-C3: the place was not pinned).
		$sent = new Placement( 9999999, 9999999, 100000, 45 );
		$kept = Covering::kept( Decks::usual(), new ArtSize( 1000, 1000 ), $sent );
		self::assertEquals( new Placement( 245438, 245438, 100000, 45 ), $kept );
		self::assertEquals( $kept, Covering::kept( Decks::usual(), new ArtSize( 1000, 1000 ), $kept ), 'kept again as it is' );
		self::assertEquals( new Placement( 133820, 435445, 100000, 0 ), Covering::kept( Decks::usual(), new ArtSize( 1000, 1000 ), new Placement( 9999999, 9999999, 100000, 0 ) ), 'unturned, it stops at the corner of its upright reach' );
	}

	public function test_every_placement_with_its_middle_on_the_deck_and_room_to_grab_is_kept_as_it_was(): void {
		foreach ( array( array( 600, 600 ), array( 3030, 4290 ), array( 6000, 1000 ), array( 1, 1000 ) ) as [ $width, $height ] ) {
			$art = new ArtSize( $width, $height );
			$room = 2 * self::least( $art );
			foreach ( array_filter( array( $room, 215900, 1000000, 3251200 ), static fn( int $printed ): bool => $printed >= $room ) as $printed ) {
				foreach ( array( 0, 1, 45, 90, 181, 359 ) as $turn ) {
					foreach ( array( array( 0, 0 ), array( -104775, 0 ), array( 0, 406400 ), array( 50000, -300000 ) ) as [ $x, $y ] ) {
						$sent = new Placement( $x, $y, $printed, $turn );
						self::assertEquals( $sent, PlacedArt::check( Decks::usual(), $art, $sent )->placement, "{$width} by {$height} at {$printed}, turned {$turn}, at {$x},{$y}" );
					}
				}
			}
		}
	}

	/**
	 * Placements of the poster 1,000,000 wide, turned a quarter, so 1,415,842 across and 1,000,000 along, and the
	 * edges of the bleed each leaves bare. A rail's bare part reaches its ends' rounds, which are bare with it.
	 *
	 * @return iterable<string, array{Placement, list<SafeEdge>}>
	 */
	public static function bares(): iterable {
		yield 'covering, in the middle' => array( new Placement( 0, 0, 1000000, 90 ), array() );
		yield 'at the covering place\'s corner' => array( new Placement( -599971, 90425, 1000000, 90 ), array() );
		yield 'toward the tail, the nose bare' => array( new Placement( 0, 150000, 1000000, 90 ), array( SafeEdge::Nose ) );
		yield 'toward the nose, the tail bare' => array( new Placement( 0, -150000, 1000000, 90 ), array( SafeEdge::Tail ) );
		yield 'far right, the left rail bare' => array( new Placement( 650000, 0, 1000000, 90 ), array( SafeEdge::Nose, SafeEdge::Tail, SafeEdge::Left ) );
		yield 'far left, the right rail bare' => array( new Placement( -650000, 0, 1000000, 90 ), array( SafeEdge::Nose, SafeEdge::Tail, SafeEdge::Right ) );
		yield 'a micrometre past the rail\'s covering place, within the slack' => array( new Placement( 599972, 0, 1000000, 90 ), array() );
		yield 'two micrometres past it' => array( new Placement( 599973, 0, 1000000, 90 ), array( SafeEdge::Nose, SafeEdge::Tail, SafeEdge::Left ) );
	}

	/**
	 * The edges each placement leaves bare.
	 *
	 * @param Placement      $placement The placement.
	 * @param list<SafeEdge> $edges     The edges.
	 */
	#[DataProvider( 'bares' )]
	public function test_the_edges_a_placement_leaves_bare( Placement $placement, array $edges ): void {
		self::assertSame( $edges, Covering::bare( Decks::usual(), self::poster(), $placement ) );
	}

	// The pre-audit walkthrough's defect 9 (D-3298): at Fit to deck the editor said the same edges "may be cut off" and
	// were left "blank". Where an edge is bare, its blank is what the shopper can put right, with Fill to edges; the
	// safe area's line names only the edges the graphic passes it at and covers.
	public function test_the_safe_areas_line_names_only_edges_the_graphic_covers(): void {
		$all = SafeEdge::cases();
		self::assertSame( array(), Covering::cutOff( $all, $all ), 'Fit to deck: every edge bare, none said cut off' );
		self::assertSame( array( SafeEdge::Left, SafeEdge::Right ), Covering::cutOff( $all, array( SafeEdge::Nose, SafeEdge::Tail ) ) );
		self::assertSame( $all, Covering::cutOff( $all, array() ), 'Fill to edges: covered, each edge may be cut off' );
		self::assertSame( array( SafeEdge::Tail ), Covering::cutOff( array( SafeEdge::Tail ), array( SafeEdge::Nose ) ) );
		self::assertSame( array(), Covering::cutOff( array(), $all ) );
		// The poster at Fit to deck, as the editor places an upload: past the safe area at each edge, and each left bare.
		$deck = Decks::usual();
		$fit  = \CreativeBranding\SkateboardBuilder\Domain\Graphic\Framing::fit( $deck, self::poster(), 0 );
		$past = PlacedArt::check( $deck, self::poster(), $fit )->edges;
		self::assertNotSame( array(), $past );
		self::assertSame( array(), Covering::cutOff( $past, Covering::bare( $deck, self::poster(), $fit ) ) );
	}

	public function test_a_graphic_smaller_than_the_deck_leaves_each_edge_it_doesnt_reach_bare(): void {
		self::assertSame( SafeEdge::cases(), Covering::bare( Decks::usual(), new ArtSize( 600, 600 ), new Placement( 0, 0, 50800, 0 ) ), 'a small graphic, all four' );
		self::assertSame( array( SafeEdge::Nose, SafeEdge::Tail ), Covering::bare( Decks::usual(), new ArtSize( 1000, 3600 ), new Placement( 0, 0, 220000, 0 ) ), 'past the rails, short of the tips' );
		self::assertSame( SafeEdge::cases(), Covering::bare( Decks::usual(), new ArtSize( 100, 1000 ), new Placement( 0, 0, 100000, 0 ) ), 'past the tips, short of the rails, and so of the rounds that meet them' );
		self::assertSame( array(), Covering::bare( Decks::usual(), new ArtSize( 1000, 9000 ), new Placement( 0, 0, 215897, 0 ) ), 'short of the rails by the slack' );
		self::assertSame( SafeEdge::cases(), Covering::bare( Decks::usual(), new ArtSize( 1000, 9000 ), new Placement( 0, 0, 215896, 0 ) ), 'a micrometre more' );
	}

	public function test_a_turned_graphic_is_read_by_its_own_sides(): void {
		$square = new ArtSize( 1000, 1000 );
		self::assertSame( array(), Covering::bare( Decks::usual(), $square, new Placement( 0, 0, 819250, 45 ) ), 'its sides past the rounds' );
		// Its corners past the rails' ends and the tips, its sides cut the rounds between them.
		self::assertSame( array( SafeEdge::Nose, SafeEdge::Tail ), Covering::bare( Decks::usual(), $square, new Placement( 0, 0, 600000, 45 ) ) );
		self::assertSame( array( SafeEdge::Nose, SafeEdge::Tail ), Covering::bare( Decks::usual(), $square, new Placement( 0, 0, 600000, 135 ) ), 'the other way' );
		// Each round reaches 321,233 along the diagonal: past a side 317,000 from the middle, short of one 325,000.
		self::assertSame( array( SafeEdge::Nose, SafeEdge::Tail ), Covering::bare( Decks::usual(), $square, new Placement( 0, 0, 634000, 45 ) ) );
		self::assertSame( array(), Covering::bare( Decks::usual(), $square, new Placement( 0, 0, 650000, 45 ) ) );
	}

	public function test_an_end_seen_from_the_far_end_reaches_only_as_far_as_where_its_round_starts(): void {
		// A square 3,000,000 wide turned 45°, its middle 1,620,000 toward the nose and left: its side toward the tail and
		// right is 120,000 short of the deck's middle that way. The nose's round, seen from there, starts 136,944 short,
		// so it is covered; the tail and both rails reach past it.
		$square = new ArtSize( 1000, 1000 );
		self::assertSame( array( SafeEdge::Tail, SafeEdge::Left, SafeEdge::Right ), Covering::bare( Decks::usual(), $square, new Placement( -1145513, -1145513, 3000000, 45 ) ) );
		self::assertSame( array( SafeEdge::Nose, SafeEdge::Left, SafeEdge::Right ), Covering::bare( Decks::usual(), $square, new Placement( -1145513, 1145513, 3000000, 45 ) ), 'toward the tail and left, the nose bare' );
	}

	/**
	 * A placement kept is kept again as it is, for any placement the pattern reads (D-3820), where a middle brought back
	 * past seven digits was capped off the rule and moved again on the next save (the 1.14.0 audit's TDOM-C1). A seeded
	 * walk (Mt19937, seed 1) over long and wide art, any middle, width and turn, with the walk's first break pinned. It
	 * covers the usual deck only, not each shape's. The walk is in the group `invariant`, which the domain's path coverage
	 * and Infection leave out, as D-059 has it; the pinned case is the next test, which they read.
	 */
	#[Group( 'invariant' )]
	public function test_a_placement_kept_is_kept_again_as_it_is_for_any_placement(): void {
		$deck   = Decks::usual();
		$random = new Randomizer( new Mt19937( 1 ) );
		$moved  = array();
		for ( $walk = 0; $walk < 20000; ++$walk ) {
			$art  = new ArtSize( $random->getInt( 10, 9000 ), $random->getInt( 10, 9000 ) );
			$sent = new Placement( $random->getInt( -9999999, 9999999 ), $random->getInt( -9999999, 9999999 ), $random->getInt( 1, 99999999 ), $random->getInt( 0, 359 ) );
			$kept = Covering::kept( $deck, $art, $sent );
			if ( $kept != Covering::kept( $deck, $art, $kept ) ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- Placements are compared by value.
				$moved[] = $sent->written();
			}
		}
		self::assertSame( array(), $moved );
	}

	/**
	 * The walk's first break, pinned: a middle brought back past seven digits along a turned graphic's own line is kept
	 * again where it was (TDOM-C1, D-4116). Turned a quarter, the far side is across: the middle is brought toward the
	 * deck's along its own line, both its coordinates by the same scale.
	 */
	public function test_a_placement_brought_back_past_seven_digits_is_kept_again_as_it_is(): void {
		$deck = Decks::usual();
		$art  = new ArtSize( 54, 2222 );
		$kept = Covering::kept( $deck, $art, new Placement( -4697618, -9950241, 66715619, 353 ) );
		self::assertEquals( $kept, Covering::kept( $deck, $art, $kept ) );
		$across = Covering::kept( $deck, $art, new Placement( -9950241, -4697618, 66715619, 97 ) );
		self::assertEquals( new Placement( -9999999, -3226569, 3251200, 97 ), $across );
		self::assertEquals( $across, Covering::kept( $deck, $art, $across ) );
	}
	// The slack is a bound, reached and kept, on each side (`TurnedReach::SLACK`, D-4229): at 100,001 µm wide a
	// 1,000 by 1,000 graphic's middle may be 133,820.5 µm across and 435,445.5 µm along, so a middle 1.5 µm past each,
	// on whole micrometres, is kept as sent, and one more is brought back to the limit, rounded.
	public function test_a_middle_as_far_past_its_limit_as_the_slack_is_kept_and_one_more_is_brought_back(): void {
		$art = new ArtSize( 1000, 1000 );
		self::assertEquals( new Placement( 133822, 0, 100001, 0 ), Covering::kept( Decks::usual(), $art, new Placement( 133822, 0, 100001, 0 ) ), 'across' );
		self::assertEquals( new Placement( 0, -435447, 100001, 0 ), Covering::kept( Decks::usual(), $art, new Placement( 0, -435447, 100001, 0 ) ), 'along' );
		self::assertEquals( new Placement( 133821, 0, 100001, 0 ), Covering::kept( Decks::usual(), $art, new Placement( 133823, 0, 100001, 0 ) ), 'across, one more' );
		self::assertEquals( new Placement( 0, -435446, 100001, 0 ), Covering::kept( Decks::usual(), $art, new Placement( 0, -435448, 100001, 0 ) ), 'along, one more' );
	}
}
