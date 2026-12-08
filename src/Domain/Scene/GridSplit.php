<?php
/**
 * A pack photo split into its four wheels.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Scene;

use function abs;
use function array_map;
use function array_slice;
use function count;
use function intdiv;
use function max;

/**
 * A pack of four wheels photographed in a square, two by two, or in a row of four, as some makers shoot a mixed pack
 * (L3-5, D-1954; m18-notes, 3D realism 4, 3). The photo is split into four cells, in reading order, and each is read as
 * a single wheel's photo is (`WheelFace`): each cell must give a face, or the photo gives none. A photo of any other
 * shape is not split. The faces' boxes are in ten-thousandths of the whole photo's width (`x`, `w`) and height (`y`,
 * `h`), with each tread's colour.
 *
 * @phpstan-type Box array{x: int, y: int, w: int, h: int, tread: string}
 *
 * @since 1.8.0
 */
final class GridSplit {

	/**
	 * A cell's samples a side, as a single wheel's photo is read.
	 *
	 * @since 1.8.0
	 */
	public const int CELL = 64;

	/**
	 * The cells across and down of each shape.
	 */
	private const array SQUARE = array( 2, 2 );

	private const array ROW = array( 4, 1 );

	/**
	 * The samples across and down to read a photo of this size at, or null where it is neither square nor a row of
	 * four: each within 3 % of its shape, as `WheelFace` holds a single wheel's photo square.
	 *
	 * @since 1.8.0
	 *
	 * @param int $width  The photo's width in pixels.
	 * @param int $height Its height.
	 * @return array{positive-int, positive-int}|null
	 */
	public static function grid( int $width, int $height ): ?array {
		$cells = self::cells( $width, $height );
		return null === $cells ? null : array( $cells[0] * self::CELL, $cells[1] * self::CELL );
	}

	/**
	 * The four wheels' faces, in reading order, or null where the photo is of neither shape, the grid is not the one
	 * `grid()` asks for, or a cell gives no face.
	 *
	 * @since 1.8.0
	 *
	 * @param int                                   $width  The photo's width in pixels.
	 * @param int                                   $height Its height.
	 * @param list<list<array{int, int, int, int}>> $grid   Its samples, row by row, as many as `grid()` asks for.
	 * @return list<Box>|null
	 */
	public static function faces( int $width, int $height, array $grid ): ?array {
		$cells = self::cells( $width, $height );
		if ( null === $cells || count( $grid ) !== $cells[1] * self::CELL ) {
			return null;
		}
		[ $across, $down ] = $cells;
		$faces             = array();
		for ( $cell = 0; $cell < PackFaces::WHEELS; $cell++ ) {
			$column = $cell % $across;
			$row    = intdiv( $cell, $across );
			$rows   = array_slice( $grid, $row * self::CELL, self::CELL );
			$face   = WheelFace::read( intdiv( $width, $across ), intdiv( $height, $down ), array_map( static fn( array $samples ): array => array_slice( $samples, $column * self::CELL, self::CELL ), $rows ) );
			if ( null === $face->tread ) {
				return null;
			}
			$faces[] = array(
				'x'     => intdiv( $column * 10000 + $face->x, $across ),
				'y'     => intdiv( $row * 10000 + $face->y, $down ),
				'w'     => intdiv( $face->size, $across ),
				'h'     => intdiv( $face->size, $down ),
				'tread' => $face->tread,
			);
		}
		return $faces;
	}

	/**
	 * The cells across and down of a photo of this size, or null where it is of neither shape.
	 *
	 * @param int $width  The photo's width in pixels.
	 * @param int $height Its height.
	 * @return array{positive-int, positive-int}|null
	 */
	private static function cells( int $width, int $height ): ?array {
		// No photo is no wider than nothing; one of no height is of neither shape below.
		if ( $width <= 0 ) {
			return null;
		}
		if ( abs( $width - $height ) * 100 <= PhotoThresholds::SHAPE_PERCENT * max( $width, $height ) ) {
			return self::SQUARE;
		}
		return abs( $width - 4 * $height ) * 100 <= PhotoThresholds::SHAPE_PERCENT * $width ? self::ROW : null;
	}
}
