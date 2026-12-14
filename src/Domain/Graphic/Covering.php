<?php
/**
 * Whether a placed graphic covers a deck, and where a moved one is kept so it does.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function abs;
use function array_filter;
use function array_values;
use function cos;
use function deg2rad;
use function in_array;
use function max;
use function min;
use function round;
use function sin;
use function sqrt;

/**
 * The covering rule (#343, D-3172; spec: The editor (A2), The server decides). A moved graphic is kept where 1.10.0 kept
 * it, its middle on the bleed, or past that anywhere the placed and turned graphic still covers the bleed, so any part
 * of a large or turned picture can be slid onto the deck. Sent where it does neither, it goes to the nearer of the two,
 * but not to the hold where that would move it along an axis the covering place keeps: only the axis that broke cover is
 * brought back (D-3299).
 * And the edges of the bleed a placement leaves bare, which the editor says.
 *
 * The graphic is read along its own sides, turned clockwise as it is drawn, not by its upright box, which covers more
 * than the graphic does at any turn but a quarter. The bleed's ends are round, as the editor draws them.
 *
 * @since 1.11.0
 */
final class Covering {

	/**
	 * The farthest a middle is written from the deck's, as `Placement::PATTERN` reads it: seven digits.
	 */
	private const int FARTHEST = 9999999;

	/**
	 * What a placement may be past covering and still be read as covering: a micrometre and a half, more than a middle
	 * written whole is moved by its rounding, so a placement kept is kept again as it is and leaves no edge bare, and
	 * never a whole number, so a placement on whole micrometres is never as far as it, where a float's error would
	 * decide.
	 */
	private const float SLACK = 1.5;

	/**
	 * The placement the server keeps: its width and turn held as `Placement::within()` holds them, its middle as the
	 * rule says.
	 *
	 * @since 1.11.0
	 *
	 * @param DeckSize  $deck The deck.
	 * @param ArtSize   $art  The graphic.
	 * @param Placement $sent The placement sent.
	 */
	public static function kept( DeckSize $deck, ArtSize $art, Placement $sent ): Placement {
		// The middle's hold, 1.10.0's: a placement on it is no distance from it, so it is kept as it was.
		$held            = $sent->within( $deck );
		$bleed           = $deck->bleed();
		[ $side, $down ] = self::sides( $held->turn );
		// Along each of its sides, its middle may be at most half the side, less how far the bleed reaches that way.
		$wide = $held->width / 2 - self::reach( $bleed, $side );
		$high = $art->height( $held->width ) / 2 - self::reach( $bleed, $down );
		if ( $wide < 0 || $high < 0 ) {
			return $held;
		}
		$along = $sent->x * $side[0] + $sent->y * $side[1];
		$below = $sent->x * $down[0] + $sent->y * $down[1];
		if ( abs( $along ) <= $wide + self::SLACK && abs( $below ) <= $high + self::SLACK ) {
			return new Placement( $sent->x, $sent->y, $held->width, $held->turn );
		}
		$along   = max( -$wide, min( $wide, $along ) );
		$below   = max( -$high, min( $high, $below ) );
		$x       = $along * $side[0] + $below * $down[0];
		$y       = $along * $side[1] + $below * $down[1];
		$there   = new Placement( self::written( $x ), self::written( $y ), $held->width, $held->turn );
		$sideway = ( $held->x !== $sent->x && $there->x === $sent->x ) || ( $held->y !== $sent->y && $there->y === $sent->y );
		// The hold would move the middle along an axis the covering place keeps as released: a drag down would jump
		// sideways (the pre-audit walkthrough's defect 8, D-3299). Only the axis that broke cover is brought back.
		return $sideway || ( $x - $sent->x ) ** 2 + ( $y - $sent->y ) ** 2 < ( $held->x - $sent->x ) ** 2 + ( $held->y - $sent->y ) ** 2
			? $there
			: $held;
	}

	/**
	 * The edges of the bleed a placement leaves bare, nose, tail, left then right: each with a point of the bleed the
	 * graphic doesn't reach. None where it covers the whole.
	 *
	 * @since 1.11.0
	 *
	 * @param DeckSize  $deck      The deck.
	 * @param ArtSize   $art       The graphic.
	 * @param Placement $placement Its placement, as kept.
	 * @return list<SafeEdge>
	 */
	public static function bare( DeckSize $deck, ArtSize $art, Placement $placement ): array {
		$bleed           = $deck->bleed();
		[ $side, $down ] = self::sides( $placement->turn );
		$half            = array( $placement->width / 2, $art->height( $placement->width ) / 2 );
		$bare            = array();
		foreach ( array( array( $side, $half[0] ), array( $down, $half[1] ) ) as [ $toward, $reach ] ) {
			foreach ( array( 1, -1 ) as $way ) {
				$d     = array( $way * $toward[0], $way * $toward[1] );
				$limit = $placement->x * $d[0] + $placement->y * $d[1] + $reach + self::SLACK;
				foreach ( self::farthest( $bleed, $d ) as $edge => $far ) {
					$bare[ $edge ] = ( $bare[ $edge ] ?? false ) || $far > $limit;
				}
			}
		}
		return array_values( array_filter( SafeEdge::cases(), static fn( SafeEdge $edge ): bool => $bare[ $edge->value ] ) );
	}

	/**
	 * The safe area's edges worth saying a graphic may be cut off at: those it passes the safe area at and covers. At an
	 * edge it leaves bare, as Fit to deck leaves each, the blank is what the shopper can put right, with Fill to edges,
	 * and is said alone, not that the same edge may be cut off too (the pre-audit walkthrough's defect 9, D-3298).
	 *
	 * @since 1.11.0
	 *
	 * @param list<SafeEdge> $past The safe area's edges the graphic passes, as `PlacedArt::check()` finds them.
	 * @param list<SafeEdge> $bare The bleed's edges it leaves bare, as `bare()` finds them.
	 * @return list<SafeEdge>
	 */
	public static function cutOff( array $past, array $bare ): array {
		return array_values( array_filter( $past, static fn( SafeEdge $edge ): bool => ! in_array( $edge, $bare, true ) ) );
	}

	/**
	 * How far each edge of the bleed reaches along a direction: each rail's straight part, and each end's round.
	 *
	 * @param Outline                   $bleed     The bleed.
	 * @param array{0: float, 1: float} $direction The direction, across then along, of length one.
	 * @return non-empty-array<string, float> By the edge's code.
	 */
	private static function farthest( Outline $bleed, array $direction ): array {
		$round       = $bleed->round();
		$rail        = $bleed->width / 2;
		$straight    = $bleed->length / 2 - $round;
		[ $dx, $dy ] = $direction;
		// An end's round: its middle, past the straight part, and the half circle's farthest point that way.
		$flat = ( $rail - $round ) * abs( $dx );
		return array(
			SafeEdge::Nose->value  => $flat - $straight * $dy + $round * sqrt( $dx ** 2 + min( 0, $dy ) ** 2 ),
			SafeEdge::Tail->value  => $flat + $straight * $dy + $round * sqrt( $dx ** 2 + max( 0, $dy ) ** 2 ),
			SafeEdge::Left->value  => -$rail * $dx + $straight * abs( $dy ),
			SafeEdge::Right->value => $rail * $dx + $straight * abs( $dy ),
		);
	}

	/**
	 * The graphic's own sides, turned clockwise as it is drawn: across its width, then down its height.
	 *
	 * @param int $turn Degrees.
	 * @return array{0: array{0: float, 1: float}, 1: array{0: float, 1: float}}
	 */
	private static function sides( int $turn ): array {
		$angle = deg2rad( $turn );
		$side  = array( cos( $angle ), sin( $angle ) );
		return array( $side, array( -$side[1], $side[0] ) );
	}

	/**
	 * How far the bleed reaches from the deck's middle along a direction: the farthest of its edges.
	 *
	 * @param Outline                   $bleed     The bleed.
	 * @param array{0: float, 1: float} $direction The direction, across then along, of length one.
	 */
	private static function reach( Outline $bleed, array $direction ): float {
		return max( self::farthest( $bleed, $direction ) );
	}

	/**
	 * An offset in whole micrometres, as far as a placement is written.
	 *
	 * @param float $offset The offset.
	 */
	private static function written( float $offset ): int {
		return max( -self::FARTHEST, min( self::FARTHEST, (int) round( $offset ) ) );
	}
}
