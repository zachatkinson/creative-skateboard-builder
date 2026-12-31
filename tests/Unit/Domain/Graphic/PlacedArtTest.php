<?php
/**
 * Placement, ArtSize, Framing, PrintBand, SafeEdge and PlacedArt.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Covering;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Framing;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintBand;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\SafeEdge;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Decks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The server decides (spec: The editor (A2)): the placement the browser sends, its offset, scale and turn as numbers,
 * is read again and kept on the deck, and the server works out the resolution at print size and the safe area itself.
 * Fit to deck, Fill to edges and Reset are its too.
 */
final class PlacedArtTest extends TestCase {

	/** An 8.25 by 32 in deck's art with bleed at 300 DPI (docs/UX-RESEARCH.md, Print rules). */
	private static function art(): ArtSize {
		return new ArtSize( 2550, 9675 );
	}

	public function test_a_placement_is_read_from_four_whole_numbers_and_written_back_the_same(): void {
		$placement = Placement::read( '-12,34,209550,359' );
		self::assertEquals( new Placement( -12, 34, 209550, 359 ), $placement );
		self::assertEquals( new Placement( 7, -8, 9, 10 ), Placement::read( '7,-8,9,10' ) );
		self::assertSame( '-12,34,209550,359', $placement?->written() );
		self::assertEquals( new Placement( 0, 0, 1, 0 ), Placement::read( '0,0,1,0' ) );
		self::assertEquals( new Placement( -9999999, 9999999, 99999999, 999 ), Placement::read( '-9999999,9999999,99999999,999' ) );
	}

	/**
	 * @return iterable<string, array{mixed}>
	 */
	public static function unread(): iterable {
		yield 'nothing' => array( null );
		yield 'a list' => array( array( '1', '2', '3', '4' ) );
		yield 'a number' => array( 12 );
		yield 'empty' => array( '' );
		yield 'three numbers' => array( '1,2,3' );
		yield 'five numbers' => array( '1,2,3,4,5' );
		yield 'words' => array( 'a,b,c,d' );
		yield 'a fraction' => array( '1.5,2,3,4' );
		yield 'no width' => array( '1,2,0,4' );
		yield 'a width with a leading nought' => array( '1,2,01,4' );
		yield 'a negative width' => array( '1,2,-3,4' );
		yield 'a negative turn' => array( '1,2,3,-4' );
		yield 'a turn past three digits' => array( '1,2,3,1000' );
		yield 'an offset past seven digits' => array( '12345678,2,3,4' );
		yield 'a down offset past seven digits' => array( '1,-12345678,3,4' );
		yield 'a width past eight digits' => array( '1,2,123456789,4' );
		yield 'spaces' => array( '1, 2, 3, 4' );
		yield 'a line after' => array( "1,2,3,4\n" );
		yield 'a sign on its own' => array( '-,2,3,4' );
		yield 'a plus' => array( '+1,2,3,4' );
	}

	#[DataProvider( 'unread' )]
	public function test_anything_else_is_no_placement( mixed $sent ): void {
		self::assertNull( Placement::read( $sent ) );
	}

	public function test_a_placement_is_kept_on_the_deck_whatever_was_sent(): void {
		$deck = Decks::usual();
		self::assertEquals( new Placement( 0, 0, 6350, 0 ), ( new Placement( 0, 0, 1, 0 ) )->within( $deck ), 'at least 1/4 in wide' );
		self::assertEquals( new Placement( 0, 0, 6350, 0 ), ( new Placement( 0, 0, 6350, 0 ) )->within( $deck ) );
		self::assertEquals( new Placement( 0, 0, 6351, 0 ), ( new Placement( 0, 0, 6351, 0 ) )->within( $deck ) );
		self::assertEquals( new Placement( 0, 0, 3251200, 0 ), ( new Placement( 0, 0, 99999999, 0 ) )->within( $deck ), 'at most four lengths of the deck wide' );
		self::assertEquals( new Placement( 0, 0, 3251200, 0 ), ( new Placement( 0, 0, 3251200, 0 ) )->within( $deck ) );
		self::assertEquals( new Placement( 0, 0, 3251199, 0 ), ( new Placement( 0, 0, 3251199, 0 ) )->within( $deck ) );
		// From 1.13.0 its middle is not held here, but by the part on the deck (Covering::kept(), #377, D-3820).
		self::assertEquals( new Placement( 9999999, -9999999, 209550, 0 ), ( new Placement( 9999999, -9999999, 209550, 0 ) )->within( $deck ), 'its middle not held' );
		self::assertEquals( new Placement( -9999999, 9999999, 209550, 0 ), ( new Placement( -9999999, 9999999, 209550, 0 ) )->within( $deck ) );
		self::assertEquals( new Placement( 0, 0, 209550, 5 ), ( new Placement( 0, 0, 209550, 725 ) )->within( $deck ), 'a turn within one circle' );
		self::assertEquals( new Placement( 0, 0, 209550, 0 ), ( new Placement( 0, 0, 209550, 360 ) )->within( $deck ) );
		self::assertEquals( new Placement( 0, 0, 209550, 359 ), ( new Placement( 0, 0, 209550, 359 ) )->within( $deck ) );
		self::assertEquals( new Placement( 0, 0, 209550, 359 ), ( new Placement( 0, 0, 209550, -1 ) )->within( $deck ) );
	}

	public function test_art_is_measured_at_its_printed_width(): void {
		$art = self::art();
		self::assertSame( 795057, $art->height( 209550 ) );
		self::assertSame( 309, $art->dpi( 209550 ) );
		self::assertSame( 300, $art->dpi( 215900 ) );
		self::assertSame( 299, $art->dpi( 215901 ) );
		self::assertSame( 64770000, $art->dpi( 1 ) );
		self::assertSame( 64770000, $art->dpi( 0 ), 'never divided by nothing' );
		self::assertSame( 1, ( new ArtSize( 0, 0 ) )->width, 'an image has a pixel at least' );
		self::assertSame( 1, ( new ArtSize( 0, -3 ) )->height );
		self::assertSame( 5, ( new ArtSize( 2, 5 ) )->height( 2 ) );
		self::assertSame( 3, ( new ArtSize( 2, 5 ) )->height( 1 ), 'rounded half up' );
		self::assertSame( 2, ( new ArtSize( 3, 5 ) )->height( 1 ) );
	}

	public function test_a_turned_arts_box_is_what_it_covers(): void {
		$art = new ArtSize( 1000, 2000 );
		self::assertSame( array( 500, 1000 ), $art->box( new Placement( 0, 0, 1000, 0 ) ) );
		self::assertSame( array( 1000, 500 ), $art->box( new Placement( 0, 0, 1000, 90 ) ) );
		self::assertSame( array( 500, 1000 ), $art->box( new Placement( 0, 0, 1000, 180 ) ) );
		self::assertSame( array( 1000, 500 ), $art->box( new Placement( 0, 0, 1000, 270 ) ) );
		// cos 30° and sin 30° of a 1000 by 2000 box: 866 + 1000 across and 500 + 1732 along, halved.
		self::assertSame( array( 933, 1116 ), $art->box( new Placement( 0, 0, 1000, 30 ) ) );
		self::assertSame( array( 933, 1116 ), $art->box( new Placement( 0, 0, 1000, 150 ) ) );
		self::assertSame( array( 933, 1116 ), $art->box( new Placement( 0, 0, 1000, 330 ) ) );
		self::assertSame( array( 1116, 933 ), $art->box( new Placement( 0, 0, 1000, 60 ) ) );
		self::assertSame( array( 1061, 1061 ), $art->box( new Placement( 0, 0, 1000, 45 ) ) );
	}

	// #323 (D-3171): 200 DPI and up prints sharp; from the shop's floor, 100 unless it sets another, to 199 may be
	// ordered once the shopper confirms it may print a little soft; under the floor it is refused.
	public function test_the_resolution_at_print_size_passes_from_200_is_confirmed_from_the_floor_and_refused_under(): void {
		self::assertSame( PrintBand::Sharp, PrintBand::of( 200 ) );
		self::assertSame( PrintBand::Sharp, PrintBand::of( 1200 ) );
		self::assertSame( PrintBand::Soft, PrintBand::of( 199 ) );
		self::assertSame( PrintBand::Soft, PrintBand::of( 100 ) );
		self::assertSame( PrintBand::Low, PrintBand::of( 99 ) );
		self::assertSame( PrintBand::Low, PrintBand::of( 0 ) );
		self::assertTrue( PrintBand::Sharp->orderable() );
		self::assertTrue( PrintBand::Soft->orderable() );
		self::assertFalse( PrintBand::Low->orderable() );
		self::assertSame( array( 'sharp', 'soft', 'low' ), array_map( static fn( PrintBand $band ): string => $band->value, PrintBand::cases() ) );
		self::assertSame( 200, PrintBand::SHARP );
		self::assertSame( 100, PrintBand::SOFT, 'the floor\'s default' );
	}

	public function test_the_shops_floor_is_where_the_soft_band_starts_never_past_the_sharp_line(): void {
		self::assertSame( PrintBand::Soft, PrintBand::of( 150, 150 ) );
		self::assertSame( PrintBand::Low, PrintBand::of( 149, 150 ) );
		self::assertSame( PrintBand::Soft, PrintBand::of( 50, 50 ) );
		self::assertSame( PrintBand::Low, PrintBand::of( 49, 50 ) );
		self::assertSame( PrintBand::Low, PrintBand::of( 199, 200 ), 'a floor at the sharp line leaves no soft band' );
		self::assertSame( PrintBand::Sharp, PrintBand::of( 200, 200 ) );
		self::assertSame( PrintBand::Low, PrintBand::of( 199, 250 ), 'a floor past the sharp line is read as it' );
		self::assertSame( PrintBand::Sharp, PrintBand::of( 200, 250 ) );
	}

	public function test_the_server_works_out_the_resolution_of_what_was_sent_never_the_browsers(): void {
		$square = new ArtSize( 600, 600 );
		self::assertSame( PrintBand::Sharp, PlacedArt::check( Decks::usual(), $square, new Placement( 0, 0, 76200, 0 ) )->band );
		$soft = PlacedArt::check( Decks::usual(), $square, new Placement( 0, 0, 76201, 0 ) );
		self::assertSame( 199, $soft->dpi );
		self::assertSame( PrintBand::Soft, $soft->band );
		self::assertSame( PrintBand::Soft, PlacedArt::check( Decks::usual(), $square, new Placement( 0, 0, 152400, 0 ) )->band );
		self::assertSame( PrintBand::Low, PlacedArt::check( Decks::usual(), $square, new Placement( 0, 0, 152401, 0 ) )->band );
		$kept = PlacedArt::check( Decks::usual(), $square, new Placement( 0, 0, 1, 0 ) );
		self::assertSame( 20955, $kept->placement->width, 'measured as kept on the deck, at the size floor' );
		self::assertSame( 727, $kept->dpi );
	}

	public function test_the_check_takes_the_shops_floor(): void {
		$square = new ArtSize( 600, 600 );
		// 600 px over 4 in is 150 DPI; a micrometre more, 149.
		self::assertSame( PrintBand::Soft, PlacedArt::check( Decks::usual(), $square, new Placement( 0, 0, 101600, 0 ), 150 )->band );
		self::assertSame( PrintBand::Low, PlacedArt::check( Decks::usual(), $square, new Placement( 0, 0, 101601, 0 ), 150 )->band );
		self::assertSame( PrintBand::Soft, PlacedArt::check( Decks::usual(), $square, new Placement( 0, 0, 101601, 0 ) )->band, '100 unless the shop sets another' );
	}

	public function test_art_in_the_safe_area_crosses_no_edge(): void {
		$placed = PlacedArt::check( Decks::usual(), new ArtSize( 600, 600 ), new Placement( 0, 0, 50800, 0 ) );
		self::assertSame( array(), $placed->edges );
		self::assertTrue( $placed->safe() );
	}

	/**
	 * @return iterable<string, array{Placement, list<SafeEdge>}>
	 */
	public static function crossings(): iterable {
		// A 2 in square: 25,400 each way from its middle. The safe area is 98,425 each side of the middle and
		// 400,050 to each tip, its ends round from 301,625, so a corner 25,400 across meets the nose's curve 396,716
		// from the middle.
		yield 'at the nose' => array( new Placement( 0, -371317, 50800, 0 ), array( SafeEdge::Nose ) );
		yield 'just inside the nose' => array( new Placement( 0, -371316, 50800, 0 ), array() );
		yield 'at the tail' => array( new Placement( 0, 371317, 50800, 0 ), array( SafeEdge::Tail ) );
		yield 'just inside the tail' => array( new Placement( 0, 371316, 50800, 0 ), array() );
		yield 'by the left rail' => array( new Placement( -73026, 0, 50800, 0 ), array( SafeEdge::Left ) );
		yield 'just inside the left rail' => array( new Placement( -73025, 0, 50800, 0 ), array() );
		yield 'by the right rail' => array( new Placement( 73026, 0, 50800, 0 ), array( SafeEdge::Right ) );
		yield 'just inside the right rail' => array( new Placement( 73025, 0, 50800, 0 ), array() );
		yield 'into the nose\'s curve on the right' => array( new Placement( 70000, -330000, 50800, 0 ), array( SafeEdge::Nose ) );
		yield 'into the nose\'s curve on the left' => array( new Placement( -70000, -330000, 50800, 0 ), array( SafeEdge::Nose ) );
		yield 'into the tail\'s curve on the right' => array( new Placement( 70000, 330000, 50800, 0 ), array( SafeEdge::Tail ) );
		yield 'into the tail\'s curve on the left' => array( new Placement( -70000, 330000, 50800, 0 ), array( SafeEdge::Tail ) );
		// A corner where the curve starts, past a rail, crosses the rail alone.
		yield 'past the right rail where the nose starts to curve' => array( new Placement( 80000, -276225, 50800, 0 ), array( SafeEdge::Right ) );
		yield 'past the left rail where the tail starts to curve' => array( new Placement( -80000, 276225, 50800, 0 ), array( SafeEdge::Left ) );
		// A corner on a rail's line, in an end's curve, crosses the end alone.
		yield 'on the left rail\'s line in the nose\'s curve' => array( new Placement( -73025, -330000, 50800, 0 ), array( SafeEdge::Nose ) );
		yield 'on the right rail\'s line in the tail\'s curve' => array( new Placement( 73025, 330000, 50800, 0 ), array( SafeEdge::Tail ) );
		yield 'a corner past both' => array( new Placement( 80000, 380000, 50800, 0 ), array( SafeEdge::Tail, SafeEdge::Right ) );
		yield 'turned 45°, past the right rail' => array( new Placement( 62505, 0, 50800, 45 ), array( SafeEdge::Right ) );
		yield 'turned 45°, just inside it' => array( new Placement( 62504, 0, 50800, 45 ), array() );
		yield 'larger than the deck' => array( new Placement( 0, 0, 900000, 0 ), array( SafeEdge::Nose, SafeEdge::Tail, SafeEdge::Left, SafeEdge::Right ) );
	}

	/**
	 * @param list<SafeEdge> $edges
	 */
	#[DataProvider( 'crossings' )]
	public function test_art_past_the_safe_area_names_each_edge_it_crosses( Placement $placement, array $edges ): void {
		$placed = PlacedArt::check( Decks::usual(), new ArtSize( 600, 600 ), $placement );
		self::assertSame( $edges, $placed->edges );
		self::assertSame( array() === $edges, $placed->safe() );
	}

	public function test_the_edges_are_named_as_codes(): void {
		self::assertSame( array( 'nose', 'tail', 'left', 'right' ), array_map( static fn( SafeEdge $edge ): string => $edge->value, SafeEdge::cases() ) );
	}

	public function test_fit_to_deck_puts_the_whole_art_inside_the_cut_line_in_the_middle(): void {
		$fit = Framing::fit( Decks::usual(), self::art(), 0 );
		self::assertEquals( new Placement( 0, 0, 209550, 0 ), $fit );
		$placed = PlacedArt::check( Decks::usual(), self::art(), $fit );
		self::assertSame( 309, $placed->dpi );
		self::assertSame( PrintBand::Sharp, $placed->band );
		// It reaches the rails, so it crosses the safe area at every edge, and the shopper is told.
		self::assertSame( array( SafeEdge::Nose, SafeEdge::Tail, SafeEdge::Left, SafeEdge::Right ), $placed->edges );
		self::assertEquals( new Placement( 0, 0, 55230, 90 ), Framing::fit( Decks::usual(), self::art(), 90 ), 'turned, it fits by its length across the deck' );
		self::assertEquals( new Placement( 0, 0, 148174, 45 ), Framing::fit( Decks::usual(), new ArtSize( 1000, 1000 ), 45 ) );
		self::assertEquals( new Placement( 0, 0, 209550, 0 ), Framing::fit( Decks::usual(), new ArtSize( 1000, 1000 ), 0 ), 'a square by the width' );
		self::assertEquals( new Placement( 0, 0, 209550, 0 ), Framing::fit( Decks::usual(), new ArtSize( 1000, 1 ), 0 ), 'a strip by the width' );
		self::assertEquals( new Placement( 0, 0, 812800, 90 ), Framing::fit( Decks::usual(), new ArtSize( 1000, 1 ), 90 ), 'a turned strip by the length' );
		self::assertEquals( new Placement( 0, 0, 202996, 0 ), Framing::fit( Decks::usual(), new ArtSize( 999, 4000 ), 0 ), '202,996.8 rounded down, so it fits' );
	}

	public function test_fill_to_edges_covers_the_bleed(): void {
		self::assertEquals( new Placement( 0, 0, 215900, 0 ), Framing::fill( Decks::usual(), self::art(), 0 ) );
		self::assertSame( 300, PlacedArt::check( Decks::usual(), self::art(), Framing::fill( Decks::usual(), self::art(), 0 ) )->dpi );
		self::assertEquals( new Placement( 0, 0, 819150, 90 ), Framing::fill( Decks::usual(), self::art(), 90 ) );
		self::assertEquals( new Placement( 0, 0, 819150, 0 ), Framing::fill( Decks::usual(), new ArtSize( 1000, 1000 ), 0 ), 'a square by the length' );
		self::assertEquals( new Placement( 0, 0, 817355, 30 ), Framing::fill( Decks::usual(), new ArtSize( 1000, 1000 ), 30 ) );
		self::assertEquals( new Placement( 0, 0, 215900, 0 ), Framing::fill( Decks::usual(), new ArtSize( 1, 1000 ), 0 ), 'a tall strip by the width' );
		self::assertEquals( new Placement( 0, 0, 216707, 0 ), Framing::fill( Decks::usual(), new ArtSize( 1000, 3780 ), 0 ), '216,706.35 rounded up, so it covers' );
	}

	// The 1.9.0 audit's ALL-A4-1 (D-2380): art wider than about 4 to 1 would need more than the widest a graphic prints
	// at, four deck lengths, to reach the ends. Fill gives the widest, and the check says the ends are bare.
	public function test_fill_stops_at_the_widest_and_art_too_wide_to_cover_leaves_the_ends(): void {
		$wide   = new ArtSize( 6000, 1000 );
		$filled = Framing::fill( Decks::usual(), $wide, 0 );
		$placed = PlacedArt::check( Decks::usual(), $wide, $filled );
		self::assertSame( Placement::WIDEST * Decks::usual()->length, $placed->placement->width );
		self::assertSame( array( 'left', 'right' ), array_map( static fn( SafeEdge $edge ): string => $edge->value, $placed->edges ), 'past the sides, short of the ends' );
		$covered = PlacedArt::check( Decks::usual(), new ArtSize( 3900, 1000 ), Framing::fill( Decks::usual(), new ArtSize( 3900, 1000 ), 0 ) );
		self::assertSame( SafeEdge::cases(), $covered->edges, 'under the widest, Fill reaches past every edge' );
	}

	public function test_reset_is_fit_to_deck_unturned(): void {
		self::assertEquals( Framing::fit( Decks::usual(), self::art(), 0 ), Framing::reset( Decks::usual(), self::art() ) );
	}

	public function test_each_framing_is_asked_by_its_code_and_keeps_the_turn_but_reset(): void {
		self::assertSame( array( 'fit', 'fill', 'reset' ), array_map( static fn( Frame $frame ): string => $frame->value, Frame::cases() ) );
		$turned = new Placement( 1000, 2000, 50800, 90 );
		self::assertEquals( Framing::fit( Decks::usual(), self::art(), 90 ), Frame::Fit->placed( Decks::usual(), self::art(), $turned ) );
		self::assertEquals( new Placement( 1000, 2000, 823150, 90 ), Frame::Fill->placed( Decks::usual(), self::art(), $turned ), 'grown where it was, by its turned sides (#443)' );
		// A graphic five times as tall as wide grows about its own middle until it covers, where it was along: as far as
		// the deck's width, and past it as far as the bleed's tip and its own place along need (#443, D-4290).
		self::assertEquals( new Placement( 0, -50000, 215900, 0 ), Frame::Fill->placed( Decks::usual(), new ArtSize( 1000, 5000 ), new Placement( 0, -50000, 50800, 0 ) ), 'kept where it was along' );
		self::assertEquals( new Placement( 0, 900000, 523830, 0 ), Frame::Fill->placed( Decks::usual(), new ArtSize( 1000, 5000 ), new Placement( 0, 900000, 50800, 0 ) ), 'grown where it was along' );
		self::assertEquals( Framing::reset( Decks::usual(), self::art() ), Frame::Reset->placed( Decks::usual(), self::art(), $turned ) );
		self::assertEquals( Framing::fit( Decks::usual(), self::art(), 0 ), Frame::Fit->placed( Decks::usual(), self::art(), null ), 'a first placing is unturned' );
		self::assertEquals( Framing::fill( Decks::usual(), self::art(), 0 ), Frame::Fill->placed( Decks::usual(), self::art(), null ), 'a first fill is unturned' );
		self::assertEquals( Framing::fit( Decks::usual(), self::art(), 90 ), Frame::Fit->placed( Decks::usual(), self::art(), new Placement( 0, 0, 50800, 450 ) ), 'a turn read within one circle' );
	}

	public function test_a_new_width_keeps_the_arts_middle_and_scale_and_checks_again(): void {
		$placement = new Placement( 0, -360000, 50800, 0 );
		$narrow    = PlacedArt::check( new DeckSize( 196850, 787400, array() ), new ArtSize( 600, 600 ), $placement );
		$wide      = PlacedArt::check( Decks::usual(), new ArtSize( 600, 600 ), $placement );
		self::assertEquals( $placement, $narrow->placement );
		self::assertEquals( $placement, $wide->placement );
		self::assertSame( $wide->dpi, $narrow->dpi );
		self::assertSame( array(), $wide->edges );
		self::assertSame( array( SafeEdge::Nose ), $narrow->edges, 'the shorter deck\'s safe area ends sooner' );
	}

	/**
	 * Fit to deck rounds down so the graphic fits, Fill to edges up so it covers, at any art and turn (the 1.14.0
	 * audit's TDOM-C2): a seeded walk (Mt19937, seed 21) over art 1 to 9,000 px a side and every turn, on the usual deck.
	 * Fit's turned box is inside the cut line's and a micrometre wider is not; Fill, where it is under the widest a
	 * graphic prints at, leaves no edge bare. The cases above pin the roundings; the walk holds them everywhere. In the
	 * group `invariant`, which the domain's path coverage and Infection leave out (D-059).
	 */
	#[Group( 'invariant' )]
	public function test_fit_always_fits_and_fill_always_covers(): void {
		$deck   = Decks::usual();
		$cut    = $deck->cut();
		$random = new Randomizer( new Mt19937( 21 ) );
		$box    = static function ( ArtSize $art, int $width, int $turn ): array {
			[ $cos, $sin ] = ArtSize::turned( $turn );
			$height        = $width * $art->height / $art->width;
			return array( $width * $cos + $height * $sin, $width * $sin + $height * $cos );
		};
		for ( $run = 0; $run < 5000; ++$run ) {
			$art  = new ArtSize( $random->getInt( 1, 9000 ), $random->getInt( 1, 9000 ) );
			$turn = $random->getInt( 0, 359 );
			$said = "seed 21, run {$run}: {$art->width} by {$art->height}, turned {$turn}";
			$fit  = Framing::fit( $deck, $art, $turn );
			[ $across, $along ] = $box( $art, $fit->width, $turn );
			self::assertTrue( $across <= $cut->width + 1e-6 && $along <= $cut->length + 1e-6, $said . ': fit inside the cut line' );
			[ $across, $along ] = $box( $art, $fit->width + 1, $turn );
			self::assertTrue( $across > $cut->width || $along > $cut->length, $said . ': a micrometre more, past it' );
			$fill = Framing::fill( $deck, $art, $turn );
			if ( $fill->width <= Placement::WIDEST * $deck->length ) {
				self::assertSame( array(), Covering::bare( $deck, $art, $fill ), $said . ': fill covers' );
			}
		}
	}
}
