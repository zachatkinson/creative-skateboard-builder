<?php
/**
 * A part's colour, read from its photo.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Scene;

use function abs;
use function array_column;
use function array_key_first;
use function array_map;
use function array_merge;
use function array_sum;
use function count;
use function implode;
use function intdiv;
use function max;
use function min;
use function sort;
use function sprintf;

use const PHP_INT_MAX;

/**
 * The colour the 3D view draws a part in, read from the part's photo on the server, as its wheels' faces are (L3-4,
 * D-1953; m18-notes, 3D realism 2 and 3): a truck's hanger, its bearings, its bolts' heads. The browser decides nothing.
 *
 * The photo is a square grid of samples over the whole of it (the adapter makes it, as for `WheelFace`), each red,
 * green, blue and opacity from 0 to 255. The part is what is neither clear nor white (`Ground`), so a white part is
 * not read, as a wheel's face on white is not. Its colour is its body's, so a part's smaller pieces, its bushings, its
 * kingpin's nut, its axle, its shadows, are outvoted by its body, and it is a colour the part has (M18's walkthrough,
 * D-2061):
 *
 * - each sample is put in a box of colours, a channel's 256 values in eight of 32;
 * - the body is the box whose samples, with those of the boxes beside it, a step away in any channel, are the most, so
 *   a body shaded across two boxes is not outvoted by a piece of one flat colour; the first such box where two are
 *   as many;
 * - its colour is the body's sample nearest the middle of each channel of the body's samples. The middle of each
 *   channel alone can be a colour no sample has: a gold hanger's red and green with a grey axle's blue read pink.
 *
 * The body's colour is named:
 *
 * - grey, its channels within 32 of each other: **black** where their middle is under 90, else **raw** metal;
 * - **gold**: red the brightest at 110 or more, green the next, the hue from 30 to 60 degrees and the spread at most
 *   160, so brass and anodised gold are, and yellow paint and copper are not;
 * - else a **colour**, the photo's own.
 *
 * Raw, black and gold are drawn in their own colours, as metal; a colour in the photo's.
 *
 * @since 1.8.0
 */
final readonly class PartColour {

	/**
	 * Raw aluminium or steel, as drawn.
	 *
	 * @since 1.8.0
	 */
	public const string RAW = '#b8bcc2';

	/**
	 * Black, as drawn.
	 *
	 * @since 1.8.0
	 */
	public const string BLACK = '#26272b';

	/**
	 * Gold, as drawn.
	 *
	 * @since 1.8.0
	 */
	public const string GOLD = '#c9a54e';

	/**
	 * The fewest samples a side the grid needs, as `WheelFace` has.
	 */
	private const int LEAST = 16;

	/**
	 * A channel's 256 values are put in eight boxes of 32, by its top three bits.
	 */
	private const int COARSE = 5;

	/**
	 * The part fills at least one sample in this many, or the photo gives no colour.
	 */
	private const int SHARE = 40;

	/**
	 * Constructor.
	 *
	 * @param Finish $finish What the part's metal is.
	 * @param string $color  The colour drawn, as `#rrggbb`.
	 */
	private function __construct( public Finish $finish, public string $color ) {}

	/**
	 * Reads a photo, or null where it is no square grid or shows too little of a part.
	 *
	 * @since 1.8.0
	 *
	 * @param list<list<array{int, int, int, int}>> $grid The photo's samples, row by row, a square grid over it whole.
	 */
	public static function read( array $grid ): ?self {
		$side = count( $grid );
		if ( $side < self::LEAST ) {
			return null;
		}
		foreach ( $grid as $row ) {
			if ( count( $row ) !== $side ) {
				return null;
			}
		}
		$ground = Ground::of( $grid );
		$part   = array();
		foreach ( $grid as $y => $row ) {
			foreach ( $row as $x => $pixel ) {
				if ( ! $ground[ $y ][ $x ] ) {
					$part[] = $pixel;
				}
			}
		}
		if ( array() === $part || count( $part ) * self::SHARE < $side * $side ) {
			return null;
		}
		return self::named( ...self::body( $part ) );
	}

	/**
	 * The body's colour: the commonest box of colours with the boxes beside it, and its sample nearest the middle of
	 * each of its channels. The samples are read in a few loops, not a call a sample (D-2013).
	 *
	 * @param non-empty-list<array{int, int, int, int}> $part The part's samples.
	 * @return array{int, int, int}
	 */
	private static function body( array $part ): array {
		$boxes = array();
		$in    = array();
		foreach ( $part as [ $red, $green, $blue ] ) {
			$box           = array( $red >> self::COARSE, $green >> self::COARSE, $blue >> self::COARSE );
			$key           = implode( ' ', $box );
			$boxes[ $key ] = $box;
			$in[ $key ][]  = array( $red, $green, $blue );
		}
		$beside = array();
		$counts = array();
		foreach ( $boxes as $key => $box ) {
			$beside[ $key ] = array();
			foreach ( $boxes as $other => $next ) {
				if ( max( abs( $box[0] - $next[0] ), abs( $box[1] - $next[1] ), abs( $box[2] - $next[2] ) ) <= 1 ) {
					$beside[ $key ][] = $other;
				}
			}
			$counts[ $key ] = array_sum( array_map( static fn( int|string $other ): int => count( $in[ $other ] ), $beside[ $key ] ) );
		}
		$most = array_key_first( $counts );
		foreach ( $counts as $key => $count ) {
			if ( $count > $counts[ $most ] ) {
				$most = $key;
			}
		}
		// The box is beside itself: its own samples first, then those of the boxes beside it.
		$body = $in[ $most ];
		foreach ( $beside[ $most ] as $other ) {
			if ( $other !== $most ) {
				$body = array_merge( $body, $in[ $other ] );
			}
		}
		return self::nearest( $body );
	}

	/**
	 * The sample nearest the middle of each channel of the samples, the first where two are as near.
	 *
	 * @param non-empty-list<array{int, int, int}> $body The body's samples.
	 * @return array{int, int, int}
	 */
	private static function nearest( array $body ): array {
		$middle  = array( self::middle( array_column( $body, 0 ) ), self::middle( array_column( $body, 1 ) ), self::middle( array_column( $body, 2 ) ) );
		$nearest = $middle;
		$least   = PHP_INT_MAX;
		foreach ( $body as $sample ) {
			$off = abs( $sample[0] - $middle[0] ) + abs( $sample[1] - $middle[1] ) + abs( $sample[2] - $middle[2] );
			if ( $off < $least ) {
				$nearest = $sample;
				$least   = $off;
			}
		}
		return $nearest;
	}

	/**
	 * The middle of a channel's samples.
	 *
	 * @param non-empty-list<int> $samples The samples.
	 */
	private static function middle( array $samples ): int {
		sort( $samples );
		return $samples[ intdiv( count( $samples ), 2 ) ];
	}

	/**
	 * A colour, named.
	 *
	 * @param int $red   Red, 0 to 255.
	 * @param int $green Green.
	 * @param int $blue  Blue.
	 */
	private static function named( int $red, int $green, int $blue ): self {
		$most   = max( $red, $green, $blue );
		$least  = min( $red, $green, $blue );
		$spread = $most - $least;
		if ( $spread <= 32 ) {
			return $most + $least < 180 ? new self( Finish::Black, self::BLACK ) : new self( Finish::Raw, self::RAW );
		}
		// The hue from 30 to 60 degrees, red first and green next: 60 × (green - blue) / spread from 30 to 60.
		if ( $green <= $red && $spread <= 2 * ( $green - $blue ) && $spread <= 160 && $red >= 110 ) {
			return new self( Finish::Gold, self::GOLD );
		}
		return new self( Finish::Colour, sprintf( '#%02x%02x%02x', $red, $green, $blue ) );
	}
}
