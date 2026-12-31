<?php
/**
 * An offset as far as a placement is written.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function max;
use function min;
use function round;

/**
 * A middle's offset in whole micrometres, held to the seven digits `Placement::PATTERN` reads. Taken out of `Covering`
 * in 1.15.0, so Fill to edges writes its middle the same (#423, D-4229).
 *
 * @since 1.15.0
 */
final class WrittenOffset {

	/**
	 * The farthest a middle is written from the deck's, as `Placement::PATTERN` reads it: seven digits.
	 *
	 * @since 1.15.0
	 */
	public const int FARTHEST = 9999999;

	/**
	 * An offset in whole micrometres, as far as a placement is written.
	 *
	 * @since 1.15.0
	 *
	 * @param float $offset The offset.
	 */
	public static function of( float $offset ): int {
		return max( -self::FARTHEST, min( self::FARTHEST, (int) round( $offset ) ) );
	}
}
