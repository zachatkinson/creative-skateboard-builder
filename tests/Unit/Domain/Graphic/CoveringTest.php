<?php
/**
 * Covering: a moved graphic kept covering the deck's bleed, not its middle on it, and the edges it leaves bare.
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
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * #343 (D-3172; spec: The editor (A2), The server decides): a placement is kept where the placed and turned graphic still
 * covers the deck's bleed, as the editor draws it, its ends round, so any part of a large or turned picture can be slid
 * onto the deck. A placement 1.10.0 kept, its middle on the bleed, is kept as it was. One that does neither goes to the
 * nearer of the two: the covering place nearest it, or its middle held on the bleed, as before; but not to the hold where
 * it would move the middle along an axis the covering place keeps as released (D-3299).
 */
final class CoveringTest extends TestCase {

	/** An 8.25 by 32 in deck: its bleed 8.5 by 32.25 in, its ends round, 107,950 to each rail and 409,575 to each tip. */
	private static function deck(): DeckSize {
		return new DeckSize( 209550, 812800, array() );
	}

	/** The owner's poster, about 3,030 by 4,290 px. */
	private static function poster(): ArtSize {
		return new ArtSize( 3030, 4290 );
	}

	/**
	 * The poster 1,000,000 µm wide, 1,415,842 high, turned a quarter: it covers the bleed while its middle is at most
	 * 90,425 from the deck's along (half its width less the bleed's 409,575) and 599,971 across (half its height less
	 * the bleed's 107,950).
	 *
	 * @return iterable<string, array{Placement, Placement}>
	 */
	public static function quarters(): iterable {
		yield 'its far end slid onto the deck, kept' => array( new Placement( -599971, 0, 1000000, 90 ), new Placement( -599971, 0, 1000000, 90 ) );
		yield 'slid past the covering place, held there, not at the middle\'s hold' => array( new Placement( -700000, 0, 1000000, 90 ), new Placement( -599971, 0, 1000000, 90 ) );
		yield 'a micrometre past it, within what a middle written whole is moved by' => array( new Placement( -599972, 0, 1000000, 90 ), new Placement( -599972, 0, 1000000, 90 ) );
		yield 'two micrometres past it' => array( new Placement( -599973, 0, 1000000, 90 ), new Placement( -599971, 0, 1000000, 90 ) );
		yield 'the other way, turned three quarters' => array( new Placement( 599971, 0, 1000000, 270 ), new Placement( 599971, 0, 1000000, 270 ) );
		yield 'half a turn, as a quarter' => array( new Placement( 0, 90425, 1000000, 180 ), new Placement( 0, 90425, 1000000, 180 ) );
		yield 'at the corner of the covering places' => array( new Placement( -599971, 90425, 1000000, 90 ), new Placement( -599971, 90425, 1000000, 90 ) );
		yield 'a micrometre toward the tail past it' => array( new Placement( -599971, 90426, 1000000, 90 ), new Placement( -599971, 90426, 1000000, 90 ) );
		yield 'two micrometres toward the tail past it' => array( new Placement( -599971, 90427, 1000000, 90 ), new Placement( -599971, 90425, 1000000, 90 ) );
		yield 'two micrometres toward the nose past it' => array( new Placement( -599971, -90427, 1000000, 90 ), new Placement( -599971, -90425, 1000000, 90 ) );
		yield 'its middle on the bleed, kept though an end is bare, as 1.10.0 kept it' => array( new Placement( 0, 200000, 1000000, 90 ), new Placement( 0, 200000, 1000000, 90 ) );
		// Its middle across where it covers, far off the nose: the hold is nearer, but would move it across too, which
		// was not what broke cover. Only the nose's axis is brought back (the pre-audit walkthrough's defect 8, D-3299).
		yield 'far off the nose, kept across where it covers, not moved to the middle\'s hold' => array( new Placement( -599971, -9999999, 1000000, 90 ), new Placement( -599971, -90425, 1000000, 90 ) );
		yield 'dragged down past covering, kept across where it was released' => array( new Placement( -164042, 225048, 1000000, 90 ), new Placement( -164042, 90425, 1000000, 90 ) );
		yield 'far off the rail, where the covering place is nearer' => array( new Placement( -9999999, 50000, 1000000, 90 ), new Placement( -599971, 50000, 1000000, 90 ) );
	}

	#[DataProvider( 'quarters' )]
	public function test_a_large_graphic_turned_a_quarter_may_be_slid_anywhere_it_still_covers_the_deck( Placement $sent, Placement $kept ): void {
		self::assertEquals( $kept, PlacedArt::check( self::deck(), self::poster(), $sent )->placement );
		self::assertEquals( $kept, Covering::kept( self::deck(), self::poster(), $kept ), 'kept again as it is' );
	}

	public function test_a_graphic_turned_a_degree_is_held_by_its_own_sides_not_by_its_upright_box(): void {
		$square = new ArtSize( 1000, 1000 );
		self::assertEquals( new Placement( 300000, 0, 1000000, 1 ), PlacedArt::check( self::deck(), $square, new Placement( 300000, 0, 1000000, 1 ) )->placement, 'it covers there' );
		// Its upright box reaches 508,650 across, so it would seem to cover at 390,000; its own side, turned, doesn't.
		self::assertEquals( new Placement( 386846, -55, 1000000, 1 ), PlacedArt::check( self::deck(), $square, new Placement( 390000, 0, 1000000, 1 ) )->placement );
	}

	public function test_a_graphic_that_cant_cover_the_deck_keeps_its_middle_on_the_bleed(): void {
		// Wider than four to one: at the widest it prints, four lengths of the deck, it is short of the ends.
		$wide = new ArtSize( 6000, 1000 );
		self::assertEquals( new Placement( 107950, 0, 3251200, 0 ), PlacedArt::check( self::deck(), $wide, new Placement( 500000, 0, 3251200, 0 ) )->placement );
		self::assertEquals( new Placement( -107950, 409575, 50800, 0 ), PlacedArt::check( self::deck(), new ArtSize( 600, 600 ), new Placement( -9999999, 9999999, 50800, 0 ) )->placement, 'a small graphic' );
		// Narrower than the bleed across, though long enough to cover it along.
		self::assertEquals( new Placement( 107950, 0, 200000, 0 ), PlacedArt::check( self::deck(), new ArtSize( 1000, 9000 ), new Placement( 300000, 0, 200000, 0 ) )->placement );
	}

	public function test_the_middles_hold_is_kept_where_it_is_nearer_than_the_covering_place(): void {
		// A square just long enough to cover, unturned: its middle may be 301,675 across from the deck's but only 50 along,
		// so a placement sent past the tail goes to the tail's hold, nearer than the covering place at 50.
		$art = new ArtSize( 1000, 1000 );
		self::assertEquals( new Placement( 0, 409575, 819250, 0 ), PlacedArt::check( self::deck(), $art, new Placement( 0, 500000, 819250, 0 ) )->placement );
		self::assertEquals( new Placement( 250000, 0, 819250, 0 ), PlacedArt::check( self::deck(), $art, new Placement( 250000, 0, 819250, 0 ) )->placement, 'past the rail, it covers' );
		self::assertEquals( new Placement( 301675, 0, 819250, 0 ), PlacedArt::check( self::deck(), $art, new Placement( 301677, 0, 819250, 0 ) )->placement );
	}

	public function test_a_graphic_exactly_as_wide_as_the_bleed_covers_it_along_one_line(): void {
		// 215,900 wide is the bleed's width: its middle may be on the deck's middle line alone across, and 561,975 along.
		$art = new ArtSize( 1000, 9000 );
		self::assertEquals( new Placement( 0, 500000, 215900, 0 ), Covering::kept( self::deck(), $art, new Placement( 10, 500000, 215900, 0 ) ), 'the covering place, ten from it, is nearer than the hold, 90,425 away' );
		self::assertEquals( new Placement( 1, 500000, 215900, 0 ), Covering::kept( self::deck(), $art, new Placement( 1, 500000, 215900, 0 ) ), 'a micrometre off it' );
		self::assertEquals( new Placement( 107950, 0, 215900, 0 ), Covering::kept( self::deck(), $art, new Placement( 200000, 0, 215900, 0 ) ), 'the hold, nearer, moving it only across' );
		self::assertEquals( new Placement( 0, 500000, 215900, 0 ), Covering::kept( self::deck(), $art, new Placement( 200000, 500000, 215900, 0 ) ), 'along where it covers: only across brought back, not to the hold (D-3299)' );
	}

	public function test_where_the_two_are_as_near_the_middles_hold_is_kept(): void {
		// The square's covering place nearest (638,909, 410,161) is (301,675, 50), and the hold (107,950, 409,575): each is
		// exactly as far, as 387,450 x less 819,050 y is 88,397,075,000 there. The hold is kept, as 1.10.0 kept it.
		self::assertEquals( new Placement( 107950, 409575, 819250, 0 ), Covering::kept( self::deck(), new ArtSize( 1000, 1000 ), new Placement( 638909, 410161, 819250, 0 ) ) );
	}

	public function test_a_graphic_covering_the_bleed_exactly_one_way_may_be_slid_the_other(): void {
		// 215,900 wide is the bleed's width: across, its middle may be on the deck's middle line alone, give or take the
		// slack, and 561,975 along.
		$tall = new ArtSize( 1000, 9000 );
		self::assertEquals( new Placement( 0, 500000, 215900, 0 ), Covering::kept( self::deck(), $tall, new Placement( 10, 500000, 215900, 0 ) ), 'the covering place, ten away, is nearer than the hold, 90,425 away' );
		self::assertEquals( new Placement( 1, 500000, 215900, 0 ), Covering::kept( self::deck(), $tall, new Placement( 1, 500000, 215900, 0 ) ), 'a micrometre off it' );
		self::assertEquals( new Placement( 107950, 0, 215900, 0 ), Covering::kept( self::deck(), $tall, new Placement( 200000, 0, 215900, 0 ) ), 'the hold, nearer, moving it only across' );
		self::assertEquals( new Placement( 0, 500000, 215900, 0 ), Covering::kept( self::deck(), $tall, new Placement( 200000, 500000, 215900, 0 ) ), 'along where it covers: only across brought back (D-3299)' );
		// Far past the tail, the covering place's end, 1,438,025 away, is nearer than the hold's, 1,590,425.
		self::assertEquals( new Placement( 0, 561975, 215900, 0 ), Covering::kept( self::deck(), $tall, new Placement( 10, 2000000, 215900, 0 ) ) );
		// 819,150 long is the bleed's length: along, its middle may be on the middle line alone.
		self::assertEquals( new Placement( 200000, 0, 819150, 0 ), Covering::kept( self::deck(), new ArtSize( 1000, 1000 ), new Placement( 200000, 10, 819150, 0 ) ) );
	}

	public function test_a_placement_as_far_past_covering_as_the_slack_is_kept(): void {
		// 1,001 high, its middle may be 459.5 along, so 461 is the slack's end.
		$art = new ArtSize( 1000, 1001 );
		self::assertEquals( new Placement( 200000, 461, 819250, 0 ), Covering::kept( self::deck(), $art, new Placement( 200000, 461, 819250, 0 ) ) );
		self::assertEquals( new Placement( 200000, 460, 819250, 0 ), Covering::kept( self::deck(), $art, new Placement( 200000, 462, 819250, 0 ) ), '459.5, written whole' );
		// 819,251 wide, its middle may be 301,675.5 across, so 301,677 is the slack's end.
		$square = new ArtSize( 1000, 1000 );
		self::assertEquals( new Placement( 301677, 0, 819251, 0 ), Covering::kept( self::deck(), $square, new Placement( 301677, 0, 819251, 0 ) ) );
		self::assertEquals( new Placement( 301676, 0, 819251, 0 ), Covering::kept( self::deck(), $square, new Placement( 301678, 0, 819251, 0 ) ) );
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
		self::assertSame( $edges, Covering::bare( self::deck(), self::poster(), $placement ) );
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
		$deck = self::deck();
		$fit  = \CreativeBranding\SkateboardBuilder\Domain\Graphic\Framing::fit( $deck, self::poster(), 0 );
		$past = PlacedArt::check( $deck, self::poster(), $fit )->edges;
		self::assertNotSame( array(), $past );
		self::assertSame( array(), Covering::cutOff( $past, Covering::bare( $deck, self::poster(), $fit ) ) );
	}

	public function test_a_graphic_smaller_than_the_deck_leaves_each_edge_it_doesnt_reach_bare(): void {
		self::assertSame( SafeEdge::cases(), Covering::bare( self::deck(), new ArtSize( 600, 600 ), new Placement( 0, 0, 50800, 0 ) ), 'a small graphic, all four' );
		self::assertSame( array( SafeEdge::Nose, SafeEdge::Tail ), Covering::bare( self::deck(), new ArtSize( 1000, 3600 ), new Placement( 0, 0, 220000, 0 ) ), 'past the rails, short of the tips' );
		self::assertSame( SafeEdge::cases(), Covering::bare( self::deck(), new ArtSize( 100, 1000 ), new Placement( 0, 0, 100000, 0 ) ), 'past the tips, short of the rails, and so of the rounds that meet them' );
		self::assertSame( array(), Covering::bare( self::deck(), new ArtSize( 1000, 9000 ), new Placement( 0, 0, 215897, 0 ) ), 'short of the rails by the slack' );
		self::assertSame( SafeEdge::cases(), Covering::bare( self::deck(), new ArtSize( 1000, 9000 ), new Placement( 0, 0, 215896, 0 ) ), 'a micrometre more' );
	}

	public function test_a_turned_graphic_is_read_by_its_own_sides(): void {
		$square = new ArtSize( 1000, 1000 );
		self::assertSame( array(), Covering::bare( self::deck(), $square, new Placement( 0, 0, 819250, 45 ) ), 'its sides past the rounds' );
		// Its corners past the rails' ends and the tips, its sides cut the rounds between them.
		self::assertSame( array( SafeEdge::Nose, SafeEdge::Tail ), Covering::bare( self::deck(), $square, new Placement( 0, 0, 600000, 45 ) ) );
		self::assertSame( array( SafeEdge::Nose, SafeEdge::Tail ), Covering::bare( self::deck(), $square, new Placement( 0, 0, 600000, 135 ) ), 'the other way' );
		// Each round reaches 321,233 along the diagonal: past a side 317,000 from the middle, short of one 325,000.
		self::assertSame( array( SafeEdge::Nose, SafeEdge::Tail ), Covering::bare( self::deck(), $square, new Placement( 0, 0, 634000, 45 ) ) );
		self::assertSame( array(), Covering::bare( self::deck(), $square, new Placement( 0, 0, 650000, 45 ) ) );
	}

	public function test_an_end_seen_from_the_far_end_reaches_only_as_far_as_where_its_round_starts(): void {
		// A square 3,000,000 wide turned 45°, its middle 1,620,000 toward the nose and left: its side toward the tail and
		// right is 120,000 short of the deck's middle that way. The nose's round, seen from there, starts 136,944 short,
		// so it is covered; the tail and both rails reach past it.
		$square = new ArtSize( 1000, 1000 );
		self::assertSame( array( SafeEdge::Tail, SafeEdge::Left, SafeEdge::Right ), Covering::bare( self::deck(), $square, new Placement( -1145513, -1145513, 3000000, 45 ) ) );
		self::assertSame( array( SafeEdge::Nose, SafeEdge::Left, SafeEdge::Right ), Covering::bare( self::deck(), $square, new Placement( -1145513, 1145513, 3000000, 45 ) ), 'toward the tail and left, the nose bare' );
	}

	/**
	 * Every placement 1.10.0 kept, its middle on the bleed, at a spread of sizes and turns.
	 *
	 * @return iterable<string, array{ArtSize, int, int}>
	 */
	public static function kept(): iterable {
		foreach ( array( array( 600, 600 ), array( 3030, 4290 ), array( 6000, 1000 ), array( 1, 1000 ) ) as [ $width, $height ] ) {
			foreach ( array( 6350, 215900, 1000000, 3251200 ) as $printed ) {
				foreach ( array( 0, 1, 45, 90, 181, 359 ) as $turn ) {
					yield "{$width} by {$height} at {$printed}, turned {$turn}" => array( new ArtSize( $width, $height ), $printed, $turn );
				}
			}
		}
	}

	/**
	 * Every placement 1.10.0 kept, kept as it was.
	 *
	 * @param ArtSize $art     The graphic.
	 * @param int     $printed Its width.
	 * @param int     $turn    Its turn.
	 */
	#[DataProvider( 'kept' )]
	public function test_every_placement_1_10_0_kept_is_kept_as_it_was( ArtSize $art, int $printed, int $turn ): void {
		foreach ( array( -107950, -1, 0, 107950 ) as $x ) {
			foreach ( array( -409575, 0, 12345, 409575 ) as $y ) {
				$sent = new Placement( $x, $y, $printed, $turn );
				self::assertEquals( $sent, PlacedArt::check( self::deck(), $art, $sent )->placement );
			}
		}
	}
}
