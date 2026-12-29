<?php
/**
 * A graphic's size in pixels.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Measure\Inch;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Rounding;

use function abs;
use function cos;
use function deg2rad;
use function intdiv;
use function max;
use function round;
use function sin;

/**
 * A graphic's pixels, and what they make at a printed width: its printed height, its resolution and, turned, the box
 * it covers on the deck (spec: The editor (A2)).
 *
 * @since 1.9.0
 */
final readonly class ArtSize {

	/**
	 * Micrometres in an inch: a hundred of `Inch::STEPS`, the inch's one home (TDOM-A2).
	 *
	 * @since 1.9.0
	 */
	public const int INCH = 100 * Inch::STEPS;

	/**
	 * A length in micrometres in inches, to the nearest ten-thousandth, through the one inch above (COH-B4-14, D-2300).
	 *
	 * @since 1.9.0
	 *
	 * @param int $micrometres The length.
	 */
	public static function inches( int $micrometres ): Measure {
		return Measure::inches( Rounding::halfUp( $micrometres * 10000, self::INCH ) );
	}

	/**
	 * Its width in pixels, one at least.
	 *
	 * @since 1.9.0
	 *
	 * @var int
	 */
	public int $width;

	/**
	 * Its height in pixels, one at least.
	 *
	 * @since 1.9.0
	 *
	 * @var int
	 */
	public int $height;

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param int $width  Its width in pixels.
	 * @param int $height Its height in pixels.
	 */
	public function __construct( int $width, int $height ) {
		$this->width  = max( 1, $width );
		$this->height = max( 1, $height );
	}

	/**
	 * Its printed height at a printed width, in its own proportion, rounded half up.
	 *
	 * @since 1.9.0
	 *
	 * @param int $printed The width it prints at, in micrometres.
	 */
	public function height( int $printed ): int {
		return Rounding::halfUp( $printed * $this->height, $this->width );
	}

	/**
	 * Its resolution at a printed width: whole dots an inch, rounded down, so a graphic just under a band is in the
	 * band below it.
	 *
	 * @since 1.9.0
	 *
	 * @param int $printed The width it prints at, in micrometres, one at least.
	 */
	public function dpi( int $printed ): int {
		return intdiv( $this->width * self::INCH, max( 1, $printed ) );
	}

	/**
	 * Half the box it covers, placed and turned: across, then along.
	 *
	 * @since 1.9.0
	 *
	 * @param Placement $placement Where it is placed.
	 * @return array{int, int}
	 */
	public function box( Placement $placement ): array {
		[ $cos, $sin ] = self::turned( $placement->turn );
		$width         = $placement->width;
		$height        = $this->height( $width );
		return array(
			(int) round( ( $width * $cos + $height * $sin ) / 2 ),
			(int) round( ( $width * $sin + $height * $cos ) / 2 ),
		);
	}

	/**
	 * A turn's cosine and sine, each made positive. At a quarter turn one is a few parts in 10¹⁷ from nought, far under a
	 * micrometre at any deck's size, so the box and the framings are whole micrometres as if it were exact.
	 *
	 * @since 1.9.0
	 *
	 * @param int $turn Degrees.
	 * @return array{float, float}
	 */
	public static function turned( int $turn ): array {
		$angle = deg2rad( $turn );
		return array( abs( cos( $angle ) ), abs( sin( $angle ) ) );
	}
}
