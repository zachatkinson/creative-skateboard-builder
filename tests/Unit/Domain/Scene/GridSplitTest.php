<?php
/**
 * A pack photo split into its four wheels.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Scene;

use CreativeBranding\SkateboardBuilder\Domain\Scene\GridSplit;
use PHPUnit\Framework\TestCase;

/**
 * L3-5 (m18-notes, 3D realism 4, 3; D-1954): a pack photographed as four wheels in a square, two by two, or in a row of
 * four, is split into four cells, each read as a wheel's own photo is (`WheelFace`). Every cell must give a face, or
 * the photo gives none. The faces' boxes are in ten-thousandths of the whole photo's width and height.
 */
final class GridSplitTest extends TestCase {

	public function test_each_cell_is_read_at_the_wheel_faces_64_samples_a_side(): void {
		self::assertSame( 64, GridSplit::CELL );
	}

	private const WHITE = array( 255, 255, 255, 255 );

	/**
	 * A photo's grid: a wheel in each cell of `GridSplit::CELL` samples, each tread its own colour, on white.
	 *
	 * @param int                             $across Cells across.
	 * @param int                             $down   Cells down.
	 * @param list<array{int, int, int, int}> $treads Each cell's tread, in reading order.
	 * @param int|null                        $empty  A cell left white.
	 * @return list<list<array{int, int, int, int}>>
	 */
	private static function photo( int $across, int $down, array $treads, ?int $empty = null ): array {
		$grid = array();
		$size = GridSplit::CELL;
		$half = intdiv( $size, 2 );
		for ( $y = 0; $y < $size * $down; $y++ ) {
			$row = array();
			for ( $x = 0; $x < $size * $across; $x++ ) {
				$cell  = intdiv( $y, $size ) * $across + intdiv( $x, $size );
				// The last cell's wheel a sample higher, so its top is at an even ten-thousandth and the others' an odd one.
				$d     = ( ( $x % $size - $half ) ** 2 + ( $y % $size - ( 3 === $cell ? $half - 1 : $half ) ) ** 2 ) / ( 28 ** 2 );
				$row[] = $cell === $empty || $d > 1 ? self::WHITE : ( $d > 0.6 ? $treads[ $cell ] : array( 60, 60, 60, 255 ) );
			}
			$grid[] = $row;
		}
		return $grid;
	}

	private const TREADS = array( array( 200, 30, 40, 255 ), array( 30, 80, 200, 255 ), array( 40, 160, 60, 255 ), array( 230, 200, 30, 255 ) );

	public function test_a_square_pack_photo_is_read_two_by_two_and_a_row_of_four_across(): void {
		self::assertSame( array( 128, 128 ), GridSplit::grid( 1200, 1200 ), 'square' );
		self::assertSame( array( 128, 128 ), GridSplit::grid( 1200, 1237 ), 'within 3 % of the longer side, as WheelFace holds a photo' );
		self::assertNull( GridSplit::grid( 1200, 1238 ), 'past it' );
		self::assertSame( array( 256, 64 ), GridSplit::grid( 2400, 600 ), 'a row of four' );
		self::assertSame( array( 256, 64 ), GridSplit::grid( 2400, 618 ), 'within 3 % of four to one' );
		self::assertNull( GridSplit::grid( 2400, 619 ) );
		self::assertSame( array( 256, 64 ), GridSplit::grid( 2400, 582 ) );
		self::assertNull( GridSplit::grid( 2400, 581 ) );
		self::assertNull( GridSplit::grid( 10000, 10310 ), 'past 3 % by a part in a thousand' );
		self::assertSame( array( 128, 128 ), GridSplit::grid( 9700, 10000 ), 'at 3 % exactly' );
		self::assertNull( GridSplit::grid( 10001, 2576 ), 'past 3 % of four to one by a part in a thousand' );
		self::assertSame( array( 256, 64 ), GridSplit::grid( 10001, 2575 ) );
		self::assertNull( GridSplit::grid( 1600, 900 ), 'neither' );
		self::assertNull( GridSplit::grid( 0, 0 ), 'no size' );
		self::assertNull( GridSplit::grid( 0, 600 ), 'no width' );
		self::assertNull( GridSplit::grid( 600, 0 ), 'no height' );
	}

	public function test_each_cell_gives_its_face_boxed_in_the_whole_photo_in_reading_order(): void {
		$faces = GridSplit::faces( 1200, 1200, self::photo( 2, 2, self::TREADS ) );
		self::assertNotNull( $faces );
		// Each wheel fills samples 4 to 60 of its cell's 64: 625 to 9531 of the cell, half that of the photo; the last's
		// rows, 3 to 59.
		self::assertSame(
			array(
				array( 'x' => 312, 'y' => 312, 'w' => 4453, 'h' => 4453, 'tread' => '#c81e28' ),
				array( 'x' => 5312, 'y' => 312, 'w' => 4453, 'h' => 4453, 'tread' => '#1e50c8' ),
				array( 'x' => 312, 'y' => 5312, 'w' => 4453, 'h' => 4453, 'tread' => '#28a03c' ),
				array( 'x' => 5312, 'y' => 5234, 'w' => 4453, 'h' => 4453, 'tread' => '#e6c81e' ),
			),
			$faces
		);
		$row = GridSplit::faces( 2400, 600, self::photo( 4, 1, self::TREADS ) );
		self::assertNotNull( $row );
		self::assertSame(
			array(
				array( 'x' => 156, 'y' => 625, 'w' => 2226, 'h' => 8906, 'tread' => '#c81e28' ),
				array( 'x' => 2656, 'y' => 625, 'w' => 2226, 'h' => 8906, 'tread' => '#1e50c8' ),
				array( 'x' => 5156, 'y' => 625, 'w' => 2226, 'h' => 8906, 'tread' => '#28a03c' ),
				array( 'x' => 7656, 'y' => 468, 'w' => 2226, 'h' => 8906, 'tread' => '#e6c81e' ),
			),
			$row,
			'a row: a quarter of the width each, the whole height'
		);
	}

	public function test_a_cell_that_gives_no_face_gives_the_photo_none(): void {
		foreach ( array( 0, 1, 2, 3 ) as $empty ) {
			self::assertNull( GridSplit::faces( 1200, 1200, self::photo( 2, 2, self::TREADS, $empty ) ), 'cell ' . $empty . ' empty' );
		}
		self::assertNull( GridSplit::faces( 2400, 600, self::photo( 4, 1, self::TREADS, 3 ) ) );
	}

	public function test_a_grid_not_the_size_the_photo_asks_for_or_a_photo_of_neither_shape_gives_none(): void {
		self::assertNull( GridSplit::faces( 1200, 1200, self::photo( 4, 1, self::TREADS ) ), 'a row\'s grid for a square photo' );
		self::assertNull( GridSplit::faces( 2400, 600, self::photo( 2, 2, self::TREADS ) ), 'a square\'s grid for a row' );
		self::assertNull( GridSplit::faces( 1600, 900, self::photo( 2, 2, self::TREADS ) ), 'neither shape' );
		$short = self::photo( 2, 2, self::TREADS );
		array_pop( $short );
		self::assertNull( GridSplit::faces( 1200, 1200, $short ), 'a row short' );
	}
}
