<?php
/**
 * The readings of a part's photo agree on their thresholds.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Scene;

use CreativeBranding\SkateboardBuilder\Domain\Scene\GridSplit;
use CreativeBranding\SkateboardBuilder\Domain\Scene\Ground;
use CreativeBranding\SkateboardBuilder\Domain\Scene\Hex;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PartColour;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PhotoShape;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PhotoThresholds;
use CreativeBranding\SkateboardBuilder\Domain\Scene\WheelFace;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-A15 (D-2336): the wheel's face, the pack's split, the ground and the part's colour each
 * wrote the 3 %, the clear opacity under 26 and the 16 samples a side. Each pair that reads the same photo agrees.
 */
final class PhotoThresholdsTest extends TestCase {

	/**
	 * A grid of one colour.
	 *
	 * @param int                         $side   Samples a side.
	 * @param array{int, int, int, int} $sample The sample.
	 * @return list<list<array{int, int, int, int}>>
	 */
	private static function grid( int $side, array $sample ): array {
		return array_fill( 0, $side, array_fill( 0, $side, $sample ) );
	}

	public function test_a_photo_a_wheel_face_takes_as_square_splits_as_a_square_and_one_it_refuses_does_not(): void {
		$within = 100 + PhotoThresholds::SHAPE_PERCENT;
		$plain  = self::grid( 32, array( 255, 255, 255, 255 ) );
		// Square enough, it is refused for the next check, a plain grid too small to read: not for its shape (the 1.14.0
		// audit's TDOM-E1, where "not not square" passed whatever came next).
		self::assertSame( WheelFace::TOO_SMALL, WheelFace::read( $within, 100, $plain )->refused );
		self::assertSame( array( 2 * GridSplit::CELL, 2 * GridSplit::CELL ), GridSplit::grid( $within, 100 ) );
		self::assertSame( WheelFace::NOT_SQUARE, WheelFace::read( $within + 1, 100, $plain )->refused );
		self::assertNull( GridSplit::grid( $within + 1, 100 ) );
	}

	public function test_the_ground_reads_a_sample_under_the_clear_opacity_as_clear(): void {
		self::assertSame( array( array( true, false ) ), Ground::of( array( array( array( 0, 0, 0, PhotoThresholds::CLEAR - 1 ), array( 0, 0, 0, PhotoThresholds::CLEAR ) ) ) ) );
	}

	public function test_a_grid_too_small_for_a_wheel_face_is_too_small_for_a_colour(): void {
		$small = self::grid( PhotoThresholds::LEAST_SIDE - 1, array( 40, 40, 40, 255 ) );
		self::assertSame( WheelFace::TOO_SMALL, WheelFace::read( 100, 100, $small )->refused );
		self::assertNull( PartColour::read( $small ) );
		self::assertNotNull( PartColour::read( self::grid( PhotoThresholds::LEAST_SIDE, array( 40, 40, 40, 255 ) ) ) );
		self::assertSame( WheelFace::NO_PLAIN_BACKGROUND, WheelFace::read( 100, 100, self::grid( PhotoThresholds::LEAST_SIDE, array( 40, 40, 40, 255 ) ) )->refused, 'large enough, it is read, and one colour all over has no plain ground' );
	}

	/**
	 * The 1.13.0 release audit's DOM-15 (D-3878): the square tests are written once, in `PhotoShape`, and a colour once,
	 * in `Hex`.
	 */
	public function test_the_shape_tests_and_the_colour_are_one_rule_each(): void {
		$within = 100 + PhotoThresholds::SHAPE_PERCENT;
		self::assertTrue( PhotoShape::square( $within, 100 ) );
		self::assertTrue( PhotoShape::square( 100, $within ), 'either side the longer' );
		self::assertFalse( PhotoShape::square( $within + 1, 100 ) );
		self::assertFalse( PhotoShape::square( 100, $within + 1 ) );
		$ragged      = self::grid( PhotoThresholds::LEAST_SIDE, array( 40, 40, 40, 255 ) );
		$ragged[3][] = array( 40, 40, 40, 255 );
		self::assertTrue( PhotoShape::grid( self::grid( PhotoThresholds::LEAST_SIDE, array( 40, 40, 40, 255 ) ) ) );
		self::assertFalse( PhotoShape::grid( $ragged ) );
		self::assertNull( PartColour::read( $ragged ), 'a ragged grid is no colour' );
		self::assertSame( WheelFace::TOO_SMALL, WheelFace::read( 100, 100, $ragged )->refused, 'nor a wheel face' );
		self::assertSame( '#0a0bff', Hex::of( 10, 11, 255 ) );
	}
}
