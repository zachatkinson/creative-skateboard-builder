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
use CreativeBranding\SkateboardBuilder\Domain\Scene\PartColour;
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
		self::assertNotSame( WheelFace::NOT_SQUARE, WheelFace::read( $within, 100, $plain )->refused );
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
		self::assertNotSame( WheelFace::TOO_SMALL, WheelFace::read( 100, 100, self::grid( PhotoThresholds::LEAST_SIDE, array( 40, 40, 40, 255 ) ) )->refused );
	}
}
