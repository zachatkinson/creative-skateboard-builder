<?php
/**
 * A part's colour, read from its photo.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Scene;

use CreativeBranding\SkateboardBuilder\Domain\Scene\Finish;
use CreativeBranding\SkateboardBuilder\Domain\Scene\PartColour;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * L3-4 (m18-notes, 3D realism 2 and 3; D-1953): the hanger's colour from the truck's photo, sampled from the metal and
 * named raw, black, gold or a colour, and the bearings' and the bolts' read the same way. The photos are made here: a
 * truck's hanger in its finish, with a kingpin, bushings of another colour and a shadow, on white or on nothing.
 */
final class PartColourTest extends TestCase {

	private const G = 64;

	private const WHITE = array( 255, 255, 255, 255 );

	private const CLEAR = array( 0, 0, 0, 0 );

	/**
	 * A photo's grid: a part in its colour over the middle rows, small bits of other colours on it, on a ground.
	 *
	 * @param array{int, int, int, int} $metal  The part's colour.
	 * @param array{int, int, int, int} $ground What is around it.
	 * @param int                       $rows   How many rows the part fills, from row 20.
	 * @return list<list<array{int, int, int, int}>>
	 */
	private static function photo( array $metal, array $ground = self::WHITE, int $rows = 24 ): array {
		$grid = array();
		for ( $y = 0; $y < self::G; $y++ ) {
			$row = array();
			for ( $x = 0; $x < self::G; $x++ ) {
				$row[] = self::pixel( $x, $y, $metal, $ground, $rows );
			}
			$grid[] = $row;
		}
		return $grid;
	}

	/**
	 * One sample of the photo.
	 *
	 * @param int                       $x      Across.
	 * @param int                       $y      Down.
	 * @param array{int, int, int, int} $metal  The part's colour.
	 * @param array{int, int, int, int} $ground What is around it.
	 * @param int                       $rows   How many rows the part fills.
	 * @return array{int, int, int, int}
	 */
	private static function pixel( int $x, int $y, array $metal, array $ground, int $rows ): array {
		if ( $y < 20 || $y >= 20 + $rows || $x < 6 || $x >= 58 ) {
			return $ground;
		}
		if ( $x >= 28 && $x < 36 && $y < 28 ) {
			return array( 220, 40, 30, 255 ); // The bushings: red, a small share.
		}
		if ( $x >= 30 && $x < 34 && $y >= 28 && $y < 32 ) {
			return array( 30, 30, 30, 255 ); // The kingpin's nut.
		}
		// A shade across the metal, lighter and darker either side of its colour.
		$shade = ( $x % 3 ) * 6 - 6;
		return array( self::clamp( $metal[0] + $shade ), self::clamp( $metal[1] + $shade ), self::clamp( $metal[2] + $shade ), $metal[3] );
	}

	private static function clamp( int $value ): int {
		return max( 0, min( 255, $value ) );
	}

	/**
	 * @return iterable<string, array{array{int, int, int, int}, Finish, string}>
	 */
	public static function finishes(): iterable {
		yield 'raw aluminium' => array( array( 176, 180, 186, 255 ), Finish::Raw, PartColour::RAW );
		yield 'polished, nearly white' => array( array( 222, 224, 226, 255 ), Finish::Raw, PartColour::RAW );
		yield 'black' => array( array( 34, 34, 38, 255 ), Finish::Black, PartColour::BLACK );
		yield 'dark grey' => array( array( 70, 72, 74, 255 ), Finish::Black, PartColour::BLACK );
		yield 'gold' => array( array( 201, 166, 75, 255 ), Finish::Gold, PartColour::GOLD );
		yield 'brass' => array( array( 180, 150, 80, 255 ), Finish::Gold, PartColour::GOLD );
		yield 'blue' => array( array( 30, 80, 200, 255 ), Finish::Colour, '#1e50c8' );
		yield 'yellow paint' => array( array( 242, 210, 27, 255 ), Finish::Colour, '#f2d21b' );
		yield 'copper' => array( array( 184, 100, 60, 255 ), Finish::Colour, '#b8643c' );
		yield 'red' => array( array( 200, 30, 40, 255 ), Finish::Colour, '#c81e28' );
		yield 'purple' => array( array( 120, 40, 160, 255 ), Finish::Colour, '#7828a0' );
	}

	/**
	 * @param array{int, int, int, int} $metal  The part's colour.
	 * @param Finish                    $finish What it is named.
	 * @param string                    $color  The colour drawn.
	 */
	#[DataProvider( 'finishes' )]
	public function test_the_metal_is_named_and_its_colour_given( array $metal, Finish $finish, string $color ): void {
		foreach ( array( 'on white' => self::WHITE, 'on nothing' => self::CLEAR ) as $case => $ground ) {
			$read = PartColour::read( self::photo( $metal, $ground ) );
			self::assertNotNull( $read, $case );
			self::assertSame( array( $finish, $color ), array( $read->finish, $read->color ), $case . ': the bushings, the nut and the shading are outvoted' );
		}
	}

	public function test_a_named_finish_is_drawn_in_its_own_colour_and_any_other_in_the_photos(): void {
		self::assertSame( array( '#b8bcc2', '#26272b', '#c9a54e' ), array( PartColour::RAW, PartColour::BLACK, PartColour::GOLD ) );
		self::assertSame( array( 'raw', 'black', 'gold', 'colour' ), array_column( Finish::cases(), 'value' ) );
	}

	public function test_a_photo_with_too_little_of_the_part_gives_no_colour(): void {
		self::assertNull( PartColour::read( self::photo( array( 176, 180, 186, 255 ), self::WHITE, 0 ) ), 'nothing on white' );
		self::assertNull( PartColour::read( self::photo( array( 176, 180, 186, 255 ), self::WHITE, 1 ) ), 'a sliver, under the share a part fills' );
		self::assertNotNull( PartColour::read( self::photo( array( 176, 180, 186, 255 ), self::WHITE, 2 ) ), 'two rows of 52 is enough' );
		self::assertNull( PartColour::read( array() ), 'no grid' );
		self::assertNull( PartColour::read( array( array( self::WHITE ) ) ), 'a grid too small' );
		self::assertNull( PartColour::read( array_fill( 0, self::G, array( self::WHITE ) ) ), 'a grid not square' );
	}

	/**
	 * A photo's grid of pieces of flat colour, laid in order from the top left, row by row, on white.
	 *
	 * @param list<array{array{int, int, int}, int}> $pieces Each piece's colour and how many samples it fills.
	 * @return list<list<array{int, int, int, int}>>
	 */
	private static function pieces( array $pieces ): array {
		$samples = array();
		foreach ( $pieces as [ $colour, $count ] ) {
			for ( $i = 0; $i < $count; $i++ ) {
				$samples[] = array( $colour[0], $colour[1], $colour[2], 255 );
			}
		}
		$samples = array_pad( $samples, self::G * self::G, self::WHITE );
		return array_chunk( $samples, self::G );
	}

	/**
	 * Reads a grid of pieces.
	 *
	 * @param list<array{array{int, int, int}, int}> $pieces Each piece's colour and how many samples it fills.
	 * @return array{Finish, string}
	 */
	private static function readPieces( array $pieces ): array {
		$read = PartColour::read( self::pieces( $pieces ) );
		self::assertNotNull( $read );
		return array( $read->finish, $read->color );
	}

	public function test_a_gold_hanger_on_a_grey_axle_is_gold_not_a_colour_no_sample_has(): void {
		// M18's walkthrough (D-2061): a gold hanger, the grey axle and its light edge. Each channel's middle alone took
		// the hanger's red and green and the axle's blue, a pink no sample has.
		$axle  = array( array( 154, 160, 166 ), 800 );
		$light = array( array( 225, 228, 240 ), 300 );
		self::assertSame( array( Finish::Gold, PartColour::GOLD ), self::readPieces( array( array( array( 201, 166, 75 ), 900 ), $axle, $light ) ), 'gold, not #c9a6a6' );
		// The sample shop's #c9a227 is past gold's spread of 160, so it is drawn as the photo's own colour, not #c9a2a6.
		self::assertSame( array( Finish::Colour, '#c9a227' ), self::readPieces( array( array( array( 201, 162, 39 ), 900 ), $axle, $light ) ), 'its own colour' );
		self::assertSame( array( Finish::Colour, '#1e50c8' ), self::readPieces( array( array( array( 30, 80, 200 ), 900 ), $axle, $light ) ), 'a blue hanger is its own blue, not #9aa0c8' );
	}

	public function test_a_black_hanger_is_black_where_it_is_the_most_of_the_part_and_raw_where_the_axle_is(): void {
		$axle   = array( array( 154, 160, 166 ), 900 );
		$yellow = array( array( 242, 230, 0 ), 200 );
		self::assertSame( array( Finish::Black, PartColour::BLACK ), self::readPieces( array( array( array( 58, 58, 58 ), 1000 ), $axle, $yellow ) ), 'the hanger the most: black' );
		self::assertSame( array( Finish::Raw, PartColour::RAW ), self::readPieces( array( array( array( 58, 58, 58 ), 800 ), $axle, $yellow ) ), 'the axle the most: raw' );
	}

	/**
	 * @return iterable<string, array{int}>
	 */
	public static function channels(): iterable {
		yield 'red' => array( 0 );
		yield 'green' => array( 1 );
		yield 'blue' => array( 2 );
	}

	#[DataProvider( 'channels' )]
	public function test_a_body_shaded_across_three_boxes_outvotes_a_flat_piece( int $channel ): void {
		// The body is 60 %, one channel shaded from 128 to 223 across three boxes of 32, each value 12 times; the flat
		// piece is 40 %, more than any one box of the body, or two.
		$pieces = array();
		for ( $value = 128; $value < 224; $value++ ) {
			$colour             = array( 40, 40, 40 );
			$colour[ $channel ] = $value;
			$pieces[]           = array( $colour, 12 );
		}
		$flat               = array( 40, 40, 40 );
		$flat[ ( $channel + 1 ) % 3 ] = 200;
		$pieces[]           = array( $flat, 768 );
		$middle             = array( 40, 40, 40 );
		$middle[ $channel ] = 176;
		self::assertSame( array( Finish::Colour, sprintf( '#%02x%02x%02x', ...$middle ) ), self::readPieces( $pieces ) );
	}

	public function test_boxes_two_apart_are_not_one_body(): void {
		// Two pieces whose blue is two boxes of 32 apart, 35 % and 25 %, are not joined, so a piece of 40 % is the body.
		$far = array( array( 40, 200, 200 ), 800 );
		$one = array( array( 200, 60, 40 ), 700 );
		$two = array( array( 200, 60, 110 ), 500 );
		self::assertSame( array( Finish::Colour, '#28c8c8' ), self::readPieces( array( $one, $two, $far ) ) );
	}

	public function test_where_two_bodies_are_as_many_the_first_is_taken(): void {
		self::assertSame( array( Finish::Colour, '#1e50c8' ), self::readPieces( array( array( array( 30, 80, 200 ), 600 ), array( array( 200, 30, 40 ), 600 ) ) ) );
		self::assertSame( array( Finish::Colour, '#c81e28' ), self::readPieces( array( array( array( 200, 30, 40 ), 600 ), array( array( 30, 80, 200 ), 600 ) ) ) );
	}

	public function test_the_colour_is_the_bodys_sample_nearest_the_middle_of_its_channels(): void {
		// One body, in boxes beside each other: the middle of each channel is #28a0c8, which no sample is; the nearest
		// sample is 10 from it, the others 20 and 30.
		$near  = array( array( 40, 150, 200 ), 500 );
		$other = array( array( 30, 160, 210 ), 400 );
		$far   = array( array( 50, 170, 190 ), 400 );
		self::assertSame( array( Finish::Colour, '#2896c8' ), self::readPieces( array( $other, $far, $near ) ) );
	}

	public function test_where_two_samples_are_as_near_the_middle_the_first_is_taken(): void {
		// One box: the middle is (42, 138, 200), and the two pieces are each 4 from it.
		$one = array( array( 40, 140, 200 ), 60 );
		$two = array( array( 44, 136, 200 ), 60 );
		$mid = array( array( 42, 138, 210 ), 30 );
		self::assertSame( array( Finish::Colour, '#288cc8' ), self::readPieces( array( $one, $two, $mid ) ) );
		self::assertSame( array( Finish::Colour, '#2c88c8' ), self::readPieces( array( $two, $one, $mid ) ) );
	}

	public function test_the_middle_sample_is_taken_not_the_mean(): void {
		// Red over three samples in every eight would pull a mean to a colour; the middle sample stays the metal.
		$grid = self::photo( array( 176, 180, 186, 255 ) );
		foreach ( $grid as $y => $row ) {
			foreach ( $row as $x => $pixel ) {
				if ( self::WHITE !== $pixel && ( $x + $y ) % 8 < 3 ) {
					$grid[ $y ][ $x ] = array( 220, 40, 30, 255 );
				}
			}
		}
		$read = PartColour::read( $grid );
		self::assertNotNull( $read );
		self::assertSame( array( Finish::Raw, PartColour::RAW ), array( $read->finish, $read->color ) );
	}

	/**
	 * @return iterable<string, array{array{int, int, int}, Finish}>
	 */
	public static function edges(): iterable {
		// Chroma, the spread of the channels: 32 is still grey, 33 a colour.
		yield 'grey at the chroma limit' => array( array( 150, 150, 182 ), Finish::Raw );
		yield 'past it' => array( array( 150, 150, 183 ), Finish::Colour );
		// Lightness, the channels' middle: under 90 black, 90 raw.
		yield 'black at its limit' => array( array( 89, 89, 89 ), Finish::Black );
		yield 'raw at its' => array( array( 90, 90, 90 ), Finish::Raw );
		// Gold: hue from 30 to 60 degrees, chroma to 160, its brightest channel 110 or more.
		yield 'hue 30' => array( array( 200, 150, 100 ), Finish::Gold );
		yield 'hue under 30' => array( array( 200, 149, 100 ), Finish::Colour );
		yield 'hue 60' => array( array( 200, 200, 100 ), Finish::Gold );
		yield 'hue over 60' => array( array( 199, 200, 100 ), Finish::Colour );
		yield 'chroma 160' => array( array( 220, 180, 60 ), Finish::Gold );
		yield 'chroma 161' => array( array( 221, 180, 60 ), Finish::Colour );
		yield 'brightest 110' => array( array( 110, 90, 60 ), Finish::Gold );
		yield 'brightest 109' => array( array( 109, 90, 60 ), Finish::Colour );
		yield 'green leads' => array( array( 40, 200, 60 ), Finish::Colour );
		yield 'blue leads' => array( array( 60, 40, 200 ), Finish::Colour );
		yield 'red leads, blue over green' => array( array( 200, 40, 60 ), Finish::Colour );
	}

	/**
	 * @param array{int, int, int} $colour The part's colour, flat.
	 * @param Finish               $finish What it is named.
	 */
	#[DataProvider( 'edges' )]
	public function test_the_limits_between_the_names( array $colour, Finish $finish ): void {
		$flat = array_fill( 0, self::G, array_fill( 0, self::G, array( $colour[0], $colour[1], $colour[2], 255 ) ) );
		$read = PartColour::read( $flat );
		self::assertNotNull( $read );
		self::assertSame( $finish, $read->finish );
		if ( Finish::Colour === $finish ) {
			self::assertSame( sprintf( '#%02x%02x%02x', ...$colour ), $read->color, 'a colour is the photo\'s' );
		}
	}

	public function test_a_white_part_is_the_ground(): void {
		$white = array( 245, 245, 245, 255 );
		self::assertNull( PartColour::read( self::photo( $white ) ), 'white on white' );
		self::assertNull( PartColour::read( self::photo( $white, self::CLEAR ) ), 'white on nothing, as a wheel\'s face is read' );
	}

	public function test_the_grid_is_square_and_16_samples_a_side_or_more(): void {
		$flat = static fn( int $across, int $down ): array => array_fill( 0, $down, array_fill( 0, $across, array( 30, 80, 200, 255 ) ) );
		self::assertNotNull( PartColour::read( $flat( 16, 16 ) ), '16 a side' );
		self::assertNull( PartColour::read( $flat( 15, 15 ) ), '15 a side' );
		self::assertNull( PartColour::read( $flat( 63, 64 ) ), 'a row short' );
		$ragged = $flat( 64, 64 );
		array_pop( $ragged[63] );
		self::assertNull( PartColour::read( $ragged ), 'the last row short' );
	}

	public function test_the_part_fills_one_sample_in_40(): void {
		// 20 a side is 400 samples, so ten of the part is enough and nine is not.
		foreach ( array( 10 => true, 9 => false ) as $count => $enough ) {
			$grid = array_fill( 0, 20, array_fill( 0, 20, self::WHITE ) );
			for ( $i = 0; $i < $count; $i++ ) {
				$grid[10][ $i ] = array( 30, 80, 200, 255 );
			}
			self::assertSame( $enough, null !== PartColour::read( $grid ), $count . ' samples' );
		}
	}
}
