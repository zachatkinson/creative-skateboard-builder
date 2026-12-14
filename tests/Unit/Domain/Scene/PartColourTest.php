<?php
/**
 * A part's colour, read from its photo.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Scene;

use CreativeBranding\SkateboardBuilder\Domain\Scene\Finish;
use CreativeBranding\SkateboardBuilder\Domain\Scene\Ground;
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
	 * A colour is its lit shade, 6 lighter than the metal's middle in each channel: a tinted body is read where it is
	 * lit (#255, D-2190). A grey one is read whole.
	 *
	 * @return iterable<string, array{array{int, int, int, int}, Finish, string}>
	 */
	public static function finishes(): iterable {
		yield 'raw aluminium' => array( array( 176, 180, 186, 255 ), Finish::Raw, PartColour::RAW );
		yield 'polished, nearly white' => array( array( 222, 224, 226, 255 ), Finish::Raw, PartColour::RAW );
		yield 'black' => array( array( 34, 34, 38, 255 ), Finish::Black, PartColour::BLACK );
		yield 'dark grey' => array( array( 70, 72, 74, 255 ), Finish::Black, PartColour::BLACK );
		yield 'gold' => array( array( 201, 166, 75, 255 ), Finish::Gold, PartColour::GOLD );
		yield 'brass' => array( array( 180, 150, 80, 255 ), Finish::Gold, PartColour::GOLD );
		yield 'blue' => array( array( 30, 80, 200, 255 ), Finish::Colour, '#2456ce' );
		yield 'yellow paint' => array( array( 242, 210, 27, 255 ), Finish::Colour, '#f8d821' );
		yield 'copper' => array( array( 184, 100, 60, 255 ), Finish::Colour, '#be6a42' );
		yield 'red' => array( array( 200, 30, 40, 255 ), Finish::Colour, '#ce242e' );
		yield 'purple' => array( array( 120, 40, 160, 255 ), Finish::Colour, '#7e2ea6' );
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
		// piece is 40 %, more than any one box of the body, or two. The body is read four fifths of the way up, at 204.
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
		$middle[ $channel ] = 204;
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
		// Four fifths of the way up the body is the first of the two pieces, lightness 240, and the second, 244, is
		// within 8 of it; the darker piece, 220, is not. The middle of the two's channels is (44, 140, 200), and each is
		// 4 from it.
		$dark = array( array( 20, 140, 200 ), 400 );
		$one  = array( array( 40, 140, 200 ), 60 );
		$two  = array( array( 44, 136, 200 ), 60 );
		self::assertSame( array( Finish::Colour, '#288cc8' ), self::readPieces( array( $dark, $one, $two ) ) );
		self::assertSame( array( Finish::Colour, '#2c88c8' ), self::readPieces( array( $dark, $two, $one ) ) );
	}

	public function test_a_tinted_body_is_read_four_fifths_of_the_way_up_its_lightness(): void {
		// 125 samples: the hundredth, counted from 0, is the first of the lighter piece's 25, and with one sample more of
		// the darker it is the last of the darker. The two are 20 apart, so neither is read with the other.
		self::assertSame( array( Finish::Colour, '#3c8cc8' ), self::readPieces( array( array( array( 40, 140, 200 ), 100 ), array( array( 60, 140, 200 ), 25 ) ) ) );
		self::assertSame( array( Finish::Colour, '#288cc8' ), self::readPieces( array( array( array( 40, 140, 200 ), 101 ), array( array( 60, 140, 200 ), 24 ) ) ) );
	}

	public function test_the_samples_within_8_of_that_lightness_are_read(): void {
		// Read at 240: the piece 8 darker is read with it and, the more of the two, is the middle; one 9 darker is not.
		$far = array( array( 8, 140, 200 ), 100 );
		$at  = array( array( 40, 140, 200 ), 40 );
		self::assertSame( array( Finish::Colour, '#208cc8' ), self::readPieces( array( $far, array( array( 32, 140, 200 ), 60 ), $at ) ), '8 darker' );
		self::assertSame( array( Finish::Colour, '#288cc8' ), self::readPieces( array( $far, array( array( 31, 140, 200 ), 60 ), $at ) ), '9 darker' );
	}

	public function test_a_grey_body_is_read_whole_not_where_it_is_lit(): void {
		// Black at its middle; its lightest fifth is raw.
		self::assertSame( array( Finish::Black, PartColour::BLACK ), self::readPieces( array( array( array( 80, 80, 80 ), 300 ), array( array( 100, 100, 100 ), 100 ) ) ) );
	}

	public function test_a_shiny_part_is_read_where_it_is_lit_not_at_its_commonest_shade(): void {
		// #255: the commonest shades of a shiny part are its darker reflections. Two thirds of this pink part is dark;
		// four fifths of the way up it is its lit face, under its brightest highlights.
		$dark  = array( array( 80, 50, 75 ), 600 );
		$half  = array( array( 140, 95, 128 ), 200 );
		$shine = array( array( 200, 140, 180 ), 100 );
		$floor = array( array( 200, 200, 200 ), 300 );
		self::assertSame( array( Finish::Colour, '#8c5f80' ), self::readPieces( array( $dark, $half, $shine, $floor ) ) );
	}

	/**
	 * @return iterable<string, array{array{int, int, int}, array{int, int, int}, array{int, int, int}, array{Finish, string}}>
	 */
	public static function tints(): iterable {
		// A dark reflection, a lit face and a few between, each the same hue, beside a grey piece of 600 that outnumbers
		// the lit face without the reflection. Tinted, the reflection joins it, and the body is read at its lit face.
		yield 'channels 16 apart' => array( array( 40, 30, 24 ), array( 200, 150, 120 ), array( 120, 90, 72 ), array( Finish::Colour, '#c89678' ) );
		yield '15 apart: grey' => array( array( 40, 30, 25 ), array( 200, 150, 120 ), array( 120, 90, 72 ), array( Finish::Raw, PartColour::RAW ) );
		yield 'the spread a quarter of the brightest' => array( array( 64, 48, 48 ), array( 200, 150, 150 ), array( 132, 99, 99 ), array( Finish::Colour, '#c89696' ) );
		yield 'under a quarter: grey' => array( array( 65, 49, 49 ), array( 200, 150, 150 ), array( 132, 99, 99 ), array( Finish::Raw, PartColour::RAW ) );
	}

	/**
	 * @param array{int, int, int}         $dark   The dark reflection, 500 samples.
	 * @param array{int, int, int}         $light  The lit face, 300.
	 * @param array{int, int, int}         $middle Between the two, 10.
	 * @param array{Finish, string}        $read   What the photo is read as.
	 */
	#[DataProvider( 'tints' )]
	public function test_a_tinted_sample_is_boxed_by_its_hue_and_any_other_by_its_shade( array $dark, array $light, array $middle, array $read ): void {
		self::assertSame( $read, self::readPieces( array( array( $dark, 500 ), array( $light, 300 ), array( $middle, 10 ), array( array( 150, 150, 150 ), 600 ) ) ) );
	}

	public function test_a_tinted_box_and_a_grey_box_are_never_beside_each_other(): void {
		// The tinted piece's hue boxes are (7, 7, 5) and the grey piece's shade boxes (7, 7, 6), a step apart: two
		// kinds, so neither joins the other, and the blue piece, more than either, is the body.
		$tinted = array( array( 80, 76, 60 ), 400 );
		$grey   = array( array( 224, 224, 210 ), 300 );
		$blue   = array( array( 30, 80, 200 ), 500 );
		self::assertSame( array( Finish::Colour, '#1e50c8' ), self::readPieces( array( $tinted, $grey, $blue ) ) );
	}

	/**
	 * A tinted sample's channels are scaled to its brightest as 255 before they are boxed: a channel 32 of 255 is in
	 * the second box, not the first.
	 *
	 * @return iterable<string, array{int, string, string}>
	 */
	public static function scaled(): iterable {
		yield 'red' => array( 0, 'RED', '#20ff00' );
		yield 'green' => array( 1, 'GREEN', '#ff2000' );
		yield 'blue' => array( 2, 'BLUE', '#ff0020' );
	}

	/**
	 * @param int    $channel The channel that varies.
	 * @param string $name    Its name.
	 * @param string $hex     The colour read: the channel at the 32s' value, never the 0s'.
	 */
	#[DataProvider( 'scaled' )]
	public function test_a_tinted_sample_is_boxed_by_its_channels_scaled_to_255( int $channel, string $name, string $hex ): void {
		// At 32 the middle piece's box is a step from the 70s' and two from the 0s': it joins the 70s, which are the
		// most with it. Boxed a step lower, it would join the 0s and make them the most.
		$colour = static function ( int $value ) use ( $channel ): array {
			$rgb             = array( 0, 0, 0 );
			$rgb[ $channel ] = $value;
			$rgb[ 0 === $channel ? 1 : 0 ] = 255;
			return $rgb;
		};
		$read   = self::readPieces( array( array( $colour( 0 ), 50 ), array( $colour( 32 ), 40 ), array( $colour( 70 ), 60 ) ) );
		self::assertSame( Finish::Colour, $read[0], $name );
		// The colour whole, each channel, not merely one that is not the 0s' (the 1.11.0 release audit's ALL-K3-9).
		self::assertSame( $hex, $read[1], $name . ': read from the 70s and the 32s, not the 0s' );
	}

	/**
	 * The real photos of #255: a pack of shiny bolts and nuts in each finish, on white with a floor shadow, as the plugin
	 * sampled each one's 300 by 300 copy into 64 by 64 (`PhotoGrid`, by GD), its red, green, blue and opacity a byte
	 * each. The drawn colours before the fix: brass and pink black, red #652a30, rose gold #694542.
	 *
	 * @return iterable<string, array{string, Finish, string}>
	 */
	public static function photos(): iterable {
		yield 'brass, drawn black' => array( 'hardware-brass', Finish::Gold, PartColour::GOLD );
		yield 'pink, drawn black' => array( 'hardware-pink', Finish::Colour, '#985c7e' );
		yield 'red, drawn much darker' => array( 'hardware-red', Finish::Colour, '#97434a' );
		yield 'rose gold, drawn much darker' => array( 'hardware-rose-gold', Finish::Colour, '#8f6861' );
		yield 'silver, raw as it was' => array( 'hardware-silver', Finish::Raw, PartColour::RAW );
	}

	/**
	 * @param string $photo  The fixture's name.
	 * @param Finish $finish What it is named.
	 * @param string $color  The colour drawn.
	 */
	#[DataProvider( 'photos' )]
	public function test_a_real_photo_of_shiny_hardware_reads_its_bodys_colour( string $photo, Finish $finish, string $color ): void {
		$grid = self::fixture( $photo );
		$read = PartColour::read( $grid );
		self::assertNotNull( $read );
		self::assertSame( array( $finish, $color ), array( $read->finish, $read->color ) );
		if ( Finish::Colour !== $finish ) {
			return;
		}
		// Close to the photo's middle tone, each channel's middle over the part's samples, as #255 measured it: within 24,
		// where 1.8.0's were up to 53 off. The tone counts the nuts' white inserts and the floor's shadow, so it is a
		// little lighter than the metal.
		$tone  = self::tone( $grid );
		$drawn = sscanf( $color, '#%02x%02x%02x' );
		foreach ( array( 0, 1, 2 ) as $channel ) {
			self::assertLessThanOrEqual( 24, abs( (int) $drawn[ $channel ] - $tone[ $channel ] ), sprintf( 'channel %d: %s against the middle tone %s', $channel, $color, sprintf( '#%02x%02x%02x', ...$tone ) ) );
		}
	}

	/**
	 * A fixture's grid.
	 *
	 * @param string $name The fixture's name.
	 * @return list<list<array{int, int, int, int}>>
	 */
	private static function fixture( string $name ): array {
		$bytes = base64_decode( (string) file_get_contents( dirname( __DIR__, 3 ) . '/Fixtures/photos/' . $name . '.rgba.b64' ), true );
		self::assertIsString( $bytes );
		self::assertSame( self::G * self::G * 4, strlen( $bytes ) );
		$grid = array();
		foreach ( str_split( $bytes, self::G * 4 ) as $row ) {
			$grid[] = array_map( static fn( string $pixel ): array => array( ord( $pixel[0] ), ord( $pixel[1] ), ord( $pixel[2] ), ord( $pixel[3] ) ), str_split( $row, 4 ) );
		}
		return $grid;
	}

	/**
	 * The photo's middle tone: each channel's middle over the samples that are not the ground.
	 *
	 * @param list<list<array{int, int, int, int}>> $grid The photo's samples.
	 * @return array{int, int, int}
	 */
	private static function tone( array $grid ): array {
		$channels = array( array(), array(), array() );
		$ground   = Ground::of( $grid );
		foreach ( $grid as $y => $row ) {
			foreach ( $row as $x => $pixel ) {
				if ( ! $ground[ $y ][ $x ] ) {
					$channels[0][] = $pixel[0];
					$channels[1][] = $pixel[1];
					$channels[2][] = $pixel[2];
				}
			}
		}
		$tone = array();
		foreach ( $channels as $values ) {
			sort( $values );
			$tone[] = $values[ intdiv( count( $values ), 2 ) ];
		}
		return array( $tone[0], $tone[1], $tone[2] );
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
