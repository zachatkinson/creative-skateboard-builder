<?php
/**
 * A length's pixels at a density.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Picture;

use CreativeBranding\SkateboardBuilder\Domain\Picture\PixelsAt;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-B-11 (D-3326): `LayerImage` and `Renditions` each worked out a length's pixels at a density,
 * in floats. One whole-number rule serves both, rounding up as `ceil()` did.
 */
final class PixelsAtTest extends TestCase {

	public function test_a_lengths_pixels_round_up_in_whole_numbers(): void {
		self::assertSame( 0, PixelsAt::of( 0, 20 ) );
		self::assertSame( 1, PixelsAt::of( 1, 20 ) );
		self::assertSame( 10, PixelsAt::of( 10000, 20 ), 'a millimetre at 10 pixels to the millimetre' );
		self::assertSame( 11, PixelsAt::of( 10001, 20 ) );
		self::assertSame( 51, PixelsAt::of( 254000, 4 ), 'an inch at 2 pixels to the millimetre' );
		// Every length up to 2 m, in steps that cross each pixel's edge, as ceil() of the float worked it out.
		foreach ( array( 2, 4, 20, 40, 80 ) as $halves ) {
			for ( $length = 0; $length <= 20000000; $length += 9973 ) {
				self::assertSame( (int) ceil( $length * $halves / 20000 ), PixelsAt::of( $length, $halves ), $length . ' at ' . $halves );
			}
		}
	}
}
