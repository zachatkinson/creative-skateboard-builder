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
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Filling;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Framing;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\TurnedReach;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Decks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * #423 (D-4229; spec: The editor (A2)): Fill to edges centred the graphic every time, and the shopper dragged it back.
 */
final class FillingTest extends TestCase {

	/**
	 * Fill to edges keeps the graphic where the shopper put it, moved only as far as it must be to cover the bleed
	 * (#423). A square on the usual deck fills by the length: along the deck it only just covers, so its middle is the
	 * deck's; across it is 819,150 µm wide on a 215,900 µm bleed, 301,625 µm of room each way, where its middle stays
	 * and past which it is brought back. Turned a quarter the same, by its own sides.
	 *
	 * @return array<string, array{Placement, Placement}>
	 */
	public static function fills(): array {
		return array(
			'kept across, centred along'       => array( new Placement( 100000, 2000, 819150, 0 ), new Placement( 100000, 0, 819150, 0 ) ),
			'brought back to the right edge'   => array( new Placement( 500000, -3000, 819150, 0 ), new Placement( 301625, 0, 819150, 0 ) ),
			'brought back to the left edge'    => array( new Placement( -500000, 0, 819150, 0 ), new Placement( -301625, 0, 819150, 0 ) ),
			'turned a quarter, kept across'    => array( new Placement( 100000, 2000, 819150, 90 ), new Placement( 100000, 0, 819150, 90 ) ),
			'in the middle stays in the middle' => array( new Placement( 0, 0, 819150, 0 ), new Placement( 0, 0, 819150, 0 ) ),
			'too narrow to cover, centred'     => array( new Placement( 5000, 5000, 100000, 0 ), new Placement( 0, 0, 100000, 0 ) ),
		);
	}

	/**
	 * @param Placement $was    Where it was, at the width that fills.
	 * @param Placement $filled Where Fill to edges puts it.
	 */
	#[DataProvider( 'fills' )]
	public function test_fill_keeps_the_graphic_where_it_was_as_far_as_it_still_covers( Placement $was, Placement $filled ): void {
		self::assertEquals( $filled, Filling::from( Decks::usual(), new ArtSize( 1000, 1000 ), $was ) );
		if ( $filled->width >= 819150 ) {
			self::assertSame( array(), Covering::bare( Decks::usual(), new ArtSize( 1000, 1000 ), $filled ) );
		}
	}

	/**
	 * The walk's first break before the slack, pinned: rounded to whole micrometres, the middle was a micrometre past its
	 * range, and a second fill moved it. Within the slack it is kept as it is.
	 */
	public function test_a_filled_graphic_rounded_past_its_range_is_kept_again_as_it_is(): void {
		$art    = new ArtSize( 1523, 4857 );
		$filled = new Placement( -5993, -5825, 260051, 3 );
		self::assertSame( $filled, Filling::from( Decks::usual(), $art, $filled ) );
	}

	/**
	 * Pinned for CI's mutation run, which leaves the seeded walk out (`--exclude-group=invariant`): a graphic turned
	 * 241° and brought back along both its turned sides, and the slack reached on each side, kept, where the limit is
	 * half a micrometre past a whole one, so a middle 1.5 µm past it is on whole micrometres.
	 */
	public function test_a_turned_graphic_is_brought_back_along_its_sides_and_the_slack_is_a_bound_reached(): void {
		self::assertEquals( new Placement( -41126, 67160, 821116, 241 ), Filling::from( Decks::usual(), new ArtSize( 1800, 3460 ), new Placement( 171862, 451401, 821116, 241 ) ), 'turned, brought back' );
		$tall = new ArtSize( 1000, 5000 );
		$across = new Placement( 7052, 0, 230001, 0 );
		$along  = new Placement( 0, 165429, 230001, 0 );
		self::assertSame( $across, Filling::from( Decks::usual(), $tall, $across ), 'across, at the slack' );
		self::assertSame( $along, Filling::from( Decks::usual(), $tall, $along ), 'along, at the slack' );
	}

	/**
	 * Fill to edges from anywhere covers, and leaves a filled graphic where it is (#423): a seeded walk (Mt19937, seed
	 * 23) over art 1 to 9,000 px a side, every turn and any middle, on the usual deck. A graphic it moves lands on the
	 * edge of where it may be, so 5 µm further the way it came it no longer covers, and one that already covers, its
	 * middle anywhere in its range, is kept as it is: a fill that always centred passes neither (the 1.15.0 audit's
	 * T-5, D-4268). In the group `invariant` (D-059); the cases above are the ones the domain's path coverage and
	 * Infection read.
	 */
	#[Group( 'invariant' )]
	public function test_fill_from_anywhere_covers_and_is_kept_again_as_it_is(): void {
		$deck   = Decks::usual();
		$random = new Randomizer( new Mt19937( 23 ) );
		for ( $walk = 0; $walk < 5000; ++$walk ) {
			$art    = new ArtSize( $random->getInt( 1, 9000 ), $random->getInt( 1, 9000 ) );
			$turn   = $random->getInt( 0, 359 );
			$width  = Framing::fill( $deck, $art, $turn )->width;
			$was    = new Placement( $random->getInt( -2000000, 2000000 ), $random->getInt( -2000000, 2000000 ), $width, $turn );
			$filled = Filling::from( $deck, $art, $was );
			$said   = "seed 23, walk {$walk}: {$art->width} by {$art->height}, turned {$turn}, at {$filled->written()}";
			self::assertSame( array(), Covering::bare( $deck, $art, $filled ), $said . ': covers' );
			self::assertEquals( $filled, Filling::from( $deck, $art, $filled ), $said . ': kept again' );
			if ( $filled->written() !== $was->written() ) {
				self::assertNotSame( array(), Covering::bare( $deck, $art, self::past( $filled, $was ) ), $said . ': on its edge' );
			}
			$covers = self::within( $deck, $art, $width, $turn, $random );
			self::assertSame( $covers, Filling::from( $deck, $art, $covers ), "{$said}: from {$covers->written()}, which covers, kept" );
		}
	}

	/**
	 * A filled graphic moved 5 µm further the way it was brought back from, on whole micrometres.
	 *
	 * @param Placement $filled Where Fill to edges put it.
	 * @param Placement $was    Where it was.
	 */
	private static function past( Placement $filled, Placement $was ): Placement {
		$x    = $was->x - $filled->x;
		$y    = $was->y - $filled->y;
		$away = hypot( $x, $y );
		return new Placement( $filled->x + (int) round( 5 * $x / $away ), $filled->y + (int) round( 5 * $y / $away ), $filled->width, $filled->turn );
	}

	/**
	 * A placement at the width that fills that already covers: its middle anywhere along each of its own sides within
	 * how far that side reaches past the bleed, on whole micrometres.
	 *
	 * @param DeckSize   $deck   The deck.
	 * @param ArtSize    $art    The graphic.
	 * @param int        $width  The width that fills.
	 * @param int        $turn   Degrees.
	 * @param Randomizer $random The walk's.
	 */
	private static function within( DeckSize $deck, ArtSize $art, int $width, int $turn, Randomizer $random ): Placement {
		[ $side, $down ] = TurnedReach::sides( $turn );
		$wide            = max( 0.0, $width / 2 - TurnedReach::reach( $deck->bleed(), $side ) );
		$high            = max( 0.0, $art->height( $width ) / 2 - TurnedReach::reach( $deck->bleed(), $down ) );
		$along           = $wide > 0 ? $random->getFloat( -$wide, $wide ) : 0.0;
		$below           = $high > 0 ? $random->getFloat( -$high, $high ) : 0.0;
		return new Placement( (int) round( $along * $side[0] + $below * $down[0] ), (int) round( $along * $side[1] + $below * $down[1] ), $width, $turn );
	}
}
