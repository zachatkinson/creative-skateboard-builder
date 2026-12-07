<?php
/**
 * A deck's outline, or one drawn from it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function abs;
use function intdiv;
use function max;
use function min;

/**
 * A deck's shape as the 3D view draws it (`assets/src/builder/three/shapes.ts`, `halfWidth()`): straight rails, and an
 * end at the nose and the tail rounded by half the width, in whole micrometres around the deck's middle (spec: The
 * editor (A2), Guides). The cut line, the bleed and the safe area are each one.
 *
 * @since 1.9.0
 */
final readonly class Outline {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param int $width  Across, rail to rail.
	 * @param int $length Along, nose to tail.
	 */
	public function __construct( public int $width, public int $length ) {}

	/**
	 * How far each end's curve runs along the deck, and each rail lies from the middle: half the width. A shape wider
	 * than long, which no deck is, is a circle of half its length.
	 *
	 * @since 1.9.0
	 */
	public function round(): int {
		return intdiv( min( $this->width, $this->length ), 2 );
	}

	/**
	 * Whether a point lies on or inside it.
	 *
	 * @since 1.9.0
	 *
	 * @param int $across Across from the middle, to the right.
	 * @param int $along  Along from the middle, to the tail.
	 */
	public function contains( int $across, int $along ): bool {
		$round = $this->round();
		// How far past the point where its end starts to curve: none between the curves, where the rails are the
		// round's distance from the middle, so one test holds both.
		$past = max( 0, abs( $along ) - ( intdiv( $this->length, 2 ) - $round ) );
		return $across ** 2 + $past ** 2 <= $round ** 2;
	}
}
