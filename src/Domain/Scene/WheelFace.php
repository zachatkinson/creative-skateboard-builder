<?php
/**
 * A wheel's outer face, read from its photo.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Scene;

use function abs;
use function array_column;
use function array_filter;
use function array_key_last;
use function array_keys;
use function array_map;
use function array_slice;
use function count;
use function intdiv;
use function is_array;
use function max;
use function min;
use function sprintf;

/**
 * The 3D view draws a wheel's outer face from the wheel's own photo, trimmed to the wheel (M15, Zach, 27 November). A
 * photo gives a face only where it is a single wheel seen face-on: square, on white or on nothing, the wheel centred
 * and filling most of it. An angled shot, a set, a box or a wheel on a coloured ground is refused with its reason, and
 * the wheel is drawn in its colour, as before. The face's box is in ten-thousandths of the photo's sides; the tread's
 * colour is the urethane's, from a ring just inside the wheel's edge.
 *
 * The photo is read from a square grid of samples over the whole of it (the adapter makes it), each a list of red,
 * green, blue and opacity from 0 to 255. Every test here is on whole numbers: distances are compared squared, and in
 * half-samples, so a sample's centre is exact.
 *
 * @since 1.5.0
 */
final class WheelFace {

	/** The photo's sides differ by more than 3 %. */
	public const string NOT_SQUARE = 'not_square';

	/** A corner of the photo is not white or clear. */
	public const string NO_PLAIN_BACKGROUND = 'no_plain_background';

	/** The wheel fills less than half the photo, or there is none. */
	public const string TOO_SMALL = 'too_small';

	/** The wheel is wider than it is tall, or taller than wide: seen at an angle. */
	public const string NOT_FACE_ON = 'not_face_on';

	/** The wheel's centre is off the photo's by more than 8 % of its side. */
	public const string NOT_CENTRED = 'not_centred';

	/** What fills the photo is not one round wheel: a set, a box, a pack. */
	public const string NOT_ONE_WHEEL = 'not_one_wheel';

	/** The fewest samples a side the grid needs. */
	private const int LEAST = 16;

	/**
	 * A reading: a face, or a refusal.
	 *
	 * @param string|null $refused Why the photo gives no face, or null.
	 * @param int         $x       The face's left edge, in ten-thousandths of the photo's width.
	 * @param int         $y       Its top edge, in ten-thousandths of the height.
	 * @param int         $size    Its side, in ten-thousandths of the photo's side.
	 * @param string|null $tread   The tread's colour, as `#rrggbb`, or null where refused.
	 */
	private function __construct(
		public readonly ?string $refused,
		public readonly int $x,
		public readonly int $y,
		public readonly int $size,
		public readonly ?string $tread,
	) {}

	/**
	 * A refusal: no face, and no box.
	 *
	 * @param string $why The reason's code.
	 */
	private static function refuse( string $why ): self {
		return new self( $why, 0, 0, 0, null );
	}

	/**
	 * Reads a photo.
	 *
	 * @since 1.5.0
	 *
	 * @param int                                   $width  The photo's width in pixels.
	 * @param int                                   $height Its height.
	 * @param list<list<array{int, int, int, int}>> $grid   Its samples, row by row, a square grid over the whole photo.
	 */
	public static function read( int $width, int $height, array $grid ): self {
		$side = count( $grid );
		$why  = self::unfit( $width, $height, $grid, $side );
		if ( null !== $why ) {
			return self::refuse( $why );
		}
		[ $at, $plain, $cut ] = self::samples( $grid, $side );
		if ( ! $plain ) {
			return self::refuse( self::NO_PLAIN_BACKGROUND );
		}
		if ( array() === $at ) {
			return self::refuse( self::TOO_SMALL );
		}
		$frame = self::frame( $at, $side );
		if ( ! is_array( $frame ) ) {
			return self::refuse( $frame );
		}
		[ $left, $top, $size ] = $frame;
		$box                   = array_map( static fn( array $row ): array => array_slice( $row, $left, $size ), array_slice( $grid, $top, $size ) );
		$tread                 = self::wheel( $box, $size, $cut );
		if ( null === $tread ) {
			return self::refuse( self::NOT_ONE_WHEEL );
		}
		return new self( null, intdiv( $left * 10000, $side ), intdiv( $top * 10000, $side ), intdiv( $size * 10000, $side ), $tread );
	}

	/**
	 * Why a photo can't be read at all, or null: a grid that is not square or too small, or a photo that is not square.
	 *
	 * @param int                                   $width  The photo's width in pixels.
	 * @param int                                   $height Its height.
	 * @param list<list<array{int, int, int, int}>> $grid   Its samples, row by row.
	 * @param int                                   $side   How many rows the grid has.
	 */
	private static function unfit( int $width, int $height, array $grid, int $side ): ?string {
		foreach ( $grid as $row ) {
			if ( count( $row ) !== $side ) {
				return self::TOO_SMALL;
			}
		}
		if ( $side < self::LEAST || $width <= 0 || $height <= 0 ) {
			return self::TOO_SMALL;
		}
		if ( abs( $width - $height ) * 100 > 3 * max( $width, $height ) ) {
			return self::NOT_SQUARE;
		}
		return null;
	}

	/**
	 * Where the wheel's samples are, row by row, whether the photo's corners are plain, nine in ten of their samples
	 * the ground, in blocks of an eighth of the side, and whether it is a cut-out, nine in ten of them clear: then its
	 * clear samples alone are its ground, so a pale wheel on nothing is read whole (#266, D-2195).
	 *
	 * @param list<list<array{int, int, int, int}>> $grid Its samples, row by row, a square grid.
	 * @param int                                   $side How many rows the grid has.
	 * @return array{0: list<array{int, int}>, 1: bool, 2: bool}
	 */
	private static function samples( array $grid, int $side ): array {
		$block = intdiv( $side, 8 );
		$edge  = array();
		foreach ( array_keys( $grid ) as $line ) {
			$edge[] = self::edge( $line, $block, $side );
		}
		$across = count( array_filter( $edge ) );
		$corner = $across * $across;
		$cut    = self::clear( $grid, $edge ) * 10 >= 9 * $corner;
		$plain  = 0;
		$at     = array();
		foreach ( Ground::of( $grid, $cut ) as $y => $row ) {
			foreach ( $row as $x => $ground ) {
				$plain += $ground && $edge[ $x ] && $edge[ $y ] ? 1 : 0;
				if ( ! $ground ) {
					$at[] = array( $x, $y );
				}
			}
		}
		return array( $at, $plain * 10 >= 9 * $corner, $cut );
	}

	/**
	 * How many of the corners' samples are clear: under a tenth opaque.
	 *
	 * @param list<list<array{int, int, int, int}>> $grid Its samples, row by row, a square grid.
	 * @param list<bool>                            $edge Whether each column or row is within a block of the edge.
	 */
	private static function clear( array $grid, array $edge ): int {
		$clear = 0;
		foreach ( $grid as $y => $row ) {
			foreach ( $row as $x => $pixel ) {
				$clear += $edge[ $x ] && $edge[ $y ] && $pixel[3] < 26 ? 1 : 0;
			}
		}
		return $clear;
	}

	/**
	 * Whether a sample's column or row is within a block of the grid's edge.
	 *
	 * @param int $at    The column or row.
	 * @param int $block How many samples a corner's block holds across.
	 * @param int $side  How many rows the grid has.
	 */
	private static function edge( int $at, int $block, int $side ): bool {
		return $at < $block || $at >= $side - $block;
	}

	/**
	 * The square the wheel fills: its left column, top row and side, in samples; or why it can't be the wheel, where it
	 * is too small, not face on or off the photo's centre.
	 *
	 * @param non-empty-list<array{int, int}> $at   Where the wheel's samples are, row by row.
	 * @param int                             $side How many rows the grid has.
	 * @return array{int, int, int}|string
	 */
	private static function frame( array $at, int $side ): array|string {
		// The rows come in order, so the first wheel sample's row is the top and the last's the bottom.
		$columns = array_column( $at, 0 );
		$left    = min( $columns );
		$right   = max( $columns );
		$top     = $at[0][1];
		$bottom  = $at[ array_key_last( $at ) ][1];
		$across  = $right - $left + 1;
		$down    = $bottom - $top + 1;
		$size    = max( $across, $down );
		if ( $size * 2 < $side ) {
			return self::TOO_SMALL;
		}
		if ( abs( $across - $down ) * 100 > 8 * $size ) {
			return self::NOT_FACE_ON;
		}
		// Twice the offset of the wheel's centre from the photo's, against 8 % of the side.
		if ( max( abs( $left + $right + 1 - $side ), abs( $top + $bottom + 1 - $side ) ) * 100 > 16 * $side ) {
			return self::NOT_CENTRED;
		}
		return array( $left, $top, $size );
	}

	/**
	 * Whether the box holds one round wheel, and if so its tread's colour. Each sample is in a band: a hundredth of the
	 * squared diameter, measured in half-samples from the box's centre, so the circle's edge is band 100. Outside it,
	 * in the box's corners, a quarter of the samples are wheel at most, which a set or a box is not; a soft shadow under
	 * the wheel, pale and near grey in the box's lowest third, is no wheel there (#266, D-2195). The wheel shows in bands 74 to
	 * 91, 86 % to 96 % of the radius, which an outline does not. The tread's colour is the mean of the wheel's samples
	 * there: inside the edge, where a photo's pixels blend with the ground, and outside the core and its print. But
	 * where more than a tenth of the ring's samples are pale, each channel 200 or more, the wheel is pale, and its tread
	 * is the mean of its pale samples there and in the rim beyond, bands 92 to 99: in the ring a pale wheel's print would
	 * read over its urethane (#266, D-2195). A dark wheel's ring is pale nowhere; its rim is, where it blends with
	 * white, so the rim alone does not say a wheel is pale.
	 *
	 * @param list<list<array{int, int, int, int}>> $box  The box's samples, row by row from its top left.
	 * @param int                                   $size The box's side.
	 * @param bool                                  $cut  Whether the photo is a cut-out.
	 * @return string|null The tread's colour, or null where the box holds no single wheel.
	 */
	private static function wheel( array $box, int $size, bool $cut ): ?string {
		$outside = 0;
		$covered = 0;
		$ring    = array( 0, 0, 0, 0, 0 );
		$pale    = array( 0, 0, 0, 0 );
		$ground  = Ground::of( $box, $cut );
		$sums    = array( $outside, $covered, $ring, $pale );
		foreach ( $box as $y => $row ) {
			$sums = self::tally( $sums, $row, $ground[ $y ], $y, $size );
		}
		[ $outside, $covered, $ring, $pale ] = $sums;
		if ( $covered * 4 > $outside || 0 === $ring[3] ) {
			return null;
		}
		// A pale wheel: more than a tenth of its ring's samples pale. Its tread is its pale samples', ring and rim.
		$tread = $ring[4] * 10 > $ring[3] ? $pale : $ring;
		return sprintf( '#%02x%02x%02x', intdiv( $tread[0], $tread[3] ), intdiv( $tread[1], $tread[3] ), intdiv( $tread[2], $tread[3] ) );
	}

	/**
	 * A row's samples added to the box's sums: the samples outside the disc, those of them that are wheel and no
	 * shadow, the ring's sums, count and pale count, and the sums and count of the pale samples in the ring and rim.
	 *
	 * @param array{int, int, array{int, int, int, int, int}, array{int, int, int, int}} $sums   The sums so far.
	 * @param list<array{int, int, int, int}>                                            $row    The row's samples.
	 * @param list<bool>                                                                 $ground Which are the ground.
	 * @param int                                                                        $y      The row.
	 * @param int                                                                        $size   The box's side.
	 * @return array{int, int, array{int, int, int, int, int}, array{int, int, int, int}}
	 */
	private static function tally( array $sums, array $row, array $ground, int $y, int $size ): array {
		[ $outside, $covered, $ring, $pale ] = $sums;
		// The lowest third of the box, where a shadow under the wheel falls.
		$low = 3 * $y >= 2 * $size;
		foreach ( $row as $x => [ $red, $green, $blue ] ) {
			$band  = intdiv( 100 * ( ( 2 * $x + 1 - $size ) ** 2 + ( 2 * $y + 1 - $size ) ** 2 ), $size * $size );
			$least = min( $red, $green, $blue );
			if ( $band >= 100 ) {
				++$outside;
				$covered += ! $ground[ $x ] && ! ( $low && $least >= 160 && max( $red, $green, $blue ) - $least <= 24 ) ? 1 : 0;
				continue;
			}
			if ( $ground[ $x ] || $band < 74 ) {
				continue;
			}
			$light = $least >= 200 ? 1 : 0;
			$pale  = array( $pale[0] + $red * $light, $pale[1] + $green * $light, $pale[2] + $blue * $light, $pale[3] + $light );
			if ( $band <= 91 ) {
				$ring = array( $ring[0] + $red, $ring[1] + $green, $ring[2] + $blue, $ring[3] + 1, $ring[4] + $light );
			}
		}
		return array( $outside, $covered, $ring, $pale );
	}
}
