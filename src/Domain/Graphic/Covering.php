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
use function intdiv;
use function max;
use function min;
use function round;
use function sin;
use function sqrt;

/**
 * The overlap rule (#377, D-3820; spec: The editor (A2), The server decides). From 1.13.0 a graphic need not cover the
 * deck: it may be as small as the size floor, its shorter side a tenth of the deck's width, and moved anywhere so long as
 * the part of it on the deck reaches at least the floor along each of its own sides. Its middle is never held: any part
 * of a large or turned picture can be brought onto the deck, and none can be lost off it. Until 1.13.0 a moved graphic
 * was kept covering the bleed, or its middle on it (#343, D-3172, D-3299). And the edges of the bleed a placement leaves
 * bare, which the editor says.
 *
 * The graphic is read along its own sides, turned clockwise as it is drawn, not by its upright box, which covers more
 * than the graphic does at any turn but a quarter. The deck's and the bleed's ends are round, as the editor draws them.
 *
 * @since 1.11.0
 */
final class Covering {

	/**
	 * The size floor's share of the deck's width: a tenth, so the graphic is still big enough to see and grab and its
	 * handles never overlap (#377).
	 */
	private const int FLOOR = 10;

	/**
	 * The farthest a middle is written from the deck's, as `Placement::PATTERN` reads it: seven digits.
	 */
	private const int FARTHEST = 9999999;

	/**
	 * What a placement may be past its hold and still be read as on it: a micrometre and a half, more than a middle
	 * written whole is moved by its rounding, so a placement kept is kept again as it is, and never a whole number, so a
	 * placement on whole micrometres is never as far as it, where a float's error would decide.
	 */
	private const float SLACK = 1.5;

	/**
	 * The placement the server keeps: its width at least the size floor's, its shorter side a tenth of the deck's width, within `Placement::within()`'s, its turn
	 * within a circle, and its middle where it was sent while the part on the deck reaches the floor along each of the
	 * graphic's own sides; past that, brought back along that side alone, as far as it broke the rule.
	 *
	 * @since 1.11.0
	 *
	 * @param DeckSize  $deck The deck.
	 * @param ArtSize   $art  The graphic.
	 * @param Placement $sent The placement sent.
	 */
	public static function kept( DeckSize $deck, ArtSize $art, Placement $sent ): Placement {
		$held            = $sent->within( $deck );
		$width           = max( $held->width, min( Placement::WIDEST * $deck->length, self::least( $deck, $art ) ) );
		$cut             = $deck->cut();
		$floor           = self::floor( $deck );
		[ $side, $down ] = self::sides( $held->turn );
		// Along each of its sides, its middle may be as far from the deck's as the deck reaches that way and half the
		// side, less the floor: there the part on the deck is the floor.
		$wide  = self::reach( $cut, $side ) + $width / 2 - $floor;
		$high  = self::reach( $cut, $down ) + $art->height( $width ) / 2 - $floor;
		$along = $held->x * $side[0] + $held->y * $side[1];
		$below = $held->x * $down[0] + $held->y * $down[1];
		if ( abs( $along ) <= $wide + self::SLACK && abs( $below ) <= $high + self::SLACK ) {
			return new Placement( $held->x, $held->y, $width, $held->turn );
		}
		$along     = max( -$wide, min( $wide, $along ) );
		$below     = max( -$high, min( $high, $below ) );
		[ $x, $y ] = self::capped( $along * $side[0] + $below * $down[0], $along * $side[1] + $below * $down[1] );
		return new Placement( self::written( $x ), self::written( $y ), $width, $held->turn );
	}

	/**
	 * A middle brought back, within the farthest a placement is written. Past it, it is brought toward the deck's middle
	 * along its own line, not capped on one side alone: the room the rule leaves is a box about the deck's middle, so a
	 * point on that line nearer the middle is still in it, and a placement kept is kept again as it is (TDOM-C1, D-4116).
	 *
	 * @param float $x Across.
	 * @param float $y Along.
	 * @return array{0: float, 1: float}
	 */
	private static function capped( float $x, float $y ): array {
		// Within the farthest the scale is exactly 1, so the middle is as it was, with no boundary to fall either side of.
		$scale = self::FARTHEST / max( abs( $x ), abs( $y ), self::FARTHEST );
		return array( $x * $scale, $y * $scale );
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
	 * The size floor on a deck: a tenth of its width, rounded up, in micrometres.
	 *
	 * @param DeckSize $deck The deck.
	 */
	private static function floor( DeckSize $deck ): int {
		return intdiv( $deck->width + self::FLOOR - 1, self::FLOOR );
	}

	/**
	 * The least width a graphic prints at on a deck: its shorter side at the floor, rounded up.
	 *
	 * @param DeckSize $deck The deck.
	 * @param ArtSize  $art  The graphic.
	 */
	private static function least( DeckSize $deck, ArtSize $art ): int {
		// Upright or square, the width is the shorter side and the floor itself; wider, the floor over the height's share.
		return intdiv( self::floor( $deck ) * max( $art->width, $art->height ) + $art->height - 1, $art->height );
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
