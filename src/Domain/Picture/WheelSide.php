<?php
/**
 * Where a wheel sits across the deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Picture;

use function intdiv;
use function max;

/**
 * Where each wheel sits across the deck, from a board's axle and wheels. A class of its own, as 1.6.0's `Board` has
 * no such method, and a request that began on 1.6.0 can hold that class (D-1352).
 *
 * @since 1.7.0
 */
final class WheelSide {

	/**
	 * How far each wheel's centre is from the deck's centre line, across it: the wheel's outer face at the axle's end,
	 * and none past the middle where a wheel is wider than its axle. The picture and the scene both place the wheels
	 * by it (S1-9, D-1121).
	 *
	 * @since 1.7.0
	 *
	 * @param Board $board The board.
	 */
	public static function of( Board $board ): int {
		return intdiv( max( $board->axle, $board->wheelWidth ) - $board->wheelWidth, 2 );
	}
}
