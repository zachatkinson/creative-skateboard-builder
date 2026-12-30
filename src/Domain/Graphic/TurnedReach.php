<?php
/**
 * How far an outline reaches along a turned graphic's own sides.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function abs;
use function cos;
use function deg2rad;
use function max;
use function min;
use function sin;
use function sqrt;

/**
 * The geometry the overlap rule (`Covering`) and Fill to edges (`Filling`) read a placed graphic by: its own sides,
 * turned clockwise as it is drawn, and how far the deck's outlines, their ends round, reach along a direction. Taken
 * out of `Covering` in 1.15.0 so Fill to edges reads the same (#423, D-4229).
 *
 * @since 1.15.0
 */
final class TurnedReach {

	/**
	 * What a placement may be past its hold and still be read as on it: a micrometre and a half, more than a middle
	 * written whole is moved by its rounding, so a placement kept is kept again as it is, and never a whole number, so a
	 * placement on whole micrometres is never as far as it, where a float's error would decide.
	 *
	 * @since 1.15.0
	 */
	public const float SLACK = 1.5;

	/**
	 * The graphic's own sides, turned clockwise as it is drawn: across its width, then down its height.
	 *
	 * @since 1.15.0
	 *
	 * @param int $turn Degrees.
	 * @return array{0: array{0: float, 1: float}, 1: array{0: float, 1: float}}
	 */
	public static function sides( int $turn ): array {
		$angle = deg2rad( $turn );
		$side  = array( cos( $angle ), sin( $angle ) );
		return array( $side, array( -$side[1], $side[0] ) );
	}

	/**
	 * A middle held in a box about the deck's middle whose sides run along the graphic's own: null where it is in the
	 * box, with the slack, so the caller keeps it as it is; else brought back along each side alone, as far as it was
	 * past it. The one clamp of the overlap rule (`Covering::kept()`) and Fill to edges (`Filling::from()`; the 1.15.0
	 * audit's P-3, D-4258).
	 *
	 * @since 1.15.0
	 *
	 * @param float                     $x    The middle across.
	 * @param float                     $y    The middle along.
	 * @param array{0: float, 1: float} $side The graphic's side across its width, as `sides()` gives it.
	 * @param array{0: float, 1: float} $down The graphic's side down its height.
	 * @param float                     $wide How far the middle may be from the deck's along `$side`.
	 * @param float                     $high How far it may be along `$down`.
	 * @return array{0: float, 1: float}|null Across then along, or null where it is held.
	 */
	public static function held( float $x, float $y, array $side, array $down, float $wide, float $high ): ?array {
		$along = $x * $side[0] + $y * $side[1];
		$below = $x * $down[0] + $y * $down[1];
		if ( abs( $along ) <= $wide + self::SLACK && abs( $below ) <= $high + self::SLACK ) {
			return null;
		}
		$along = max( -$wide, min( $wide, $along ) );
		$below = max( -$high, min( $high, $below ) );
		return array( $along * $side[0] + $below * $down[0], $along * $side[1] + $below * $down[1] );
	}

	/**
	 * How far an outline reaches from the deck's middle along a direction: the farthest of its edges.
	 *
	 * @since 1.15.0
	 *
	 * @param Outline                   $outline   The outline.
	 * @param array{0: float, 1: float} $direction The direction, across then along, of length one.
	 */
	public static function reach( Outline $outline, array $direction ): float {
		return max( self::farthest( $outline, $direction ) );
	}

	/**
	 * How far each edge of an outline reaches along a direction: each rail's straight part, and each end's round.
	 *
	 * @since 1.15.0
	 *
	 * @param Outline                   $outline   The outline.
	 * @param array{0: float, 1: float} $direction The direction, across then along, of length one.
	 * @return non-empty-array<string, float> By the edge's code.
	 */
	public static function farthest( Outline $outline, array $direction ): array {
		$round       = $outline->round();
		$rail        = $outline->width / 2;
		$straight    = $outline->length / 2 - $round;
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
}
