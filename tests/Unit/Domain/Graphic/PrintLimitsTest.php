<?php
/**
 * The limits ImageMagick draws a print file under.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimit;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimits;
use PHPUnit\Framework\TestCase;

/**
 * The release audit's PERF-3 (D-3052): ImageMagick 6 as Debian 12 and Ubuntu 24.04 ship it takes an image up to
 * 16,000 pixels a side, and a 600 DPI file of an 8.5 by 32.5 in deck is 19,650 tall. The job reads the limits first
 * and says which the file is past; only what is sure to fail is refused.
 */
final class PrintLimitsTest extends TestCase {

	private const MIB = 1048576;

	/**
	 * A layout on the 8.5 by 32.5 in deck with its 1/8 in bleed: 2,625 by 9,825 pixels at 300 DPI, the graphic 2 in
	 * wide and 4 in tall, 600 by 1,200 pixels there.
	 */
	private static function layout( int $dpi = 300, int $turn = 0, int $placed = 50800 ): PrintLayout {
		$layout = PrintLayout::of( new GraphicLine( str_repeat( 'a', 32 ), 1, 2, new Placement( 0, 0, $placed, $turn ), 300, PrintLimits::DECK[0], PrintLimits::DECK[1] ), new ArtSize( 2000, 4000 ), $dpi, 125 );
		self::assertNotNull( $layout );
		return $layout;
	}

	/**
	 * Debian 12's policy, with ImageMagick 6's 16 bits a channel: 8 bytes a pixel.
	 */
	private static function debian( int $width = 16000, int $height = 16000, int $area = 128000000, int $memory = 256 * self::MIB, int $disk = 1024 * self::MIB ): PrintLimits {
		return new PrintLimits( $width, $height, $area, $memory, $disk, 8 );
	}

	public function test_the_default_resolution_is_inside_debians_limits_and_600_dpi_is_past_its_side(): void {
		self::assertNull( self::debian()->past( self::layout() ) );
		$sheet = self::layout( 600 );
		self::assertSame( array( 5250, 19650 ), array( $sheet->width, $sheet->height ) );
		self::assertSame( PrintLimit::Side, self::debian()->past( $sheet ), '19,650 pixels tall, past 16,000' );
	}

	// What `Imagick::getResourceLimit()` answers: a whole number, or a float for one past a whole number's range, which
	// is how ImageMagick says a limit no policy sets; some builds answer below nothing for the same.
	public function test_the_limits_imagemagick_answers_are_read_as_whole_numbers(): void {
		$limits = PrintLimits::given( 16000, 16000.0, 1.28e8, 268435456, 0, 16 );
		self::assertSame( array( 16000, 16000, 128000000, 268435456, 0, 8 ), array( $limits->width, $limits->height, $limits->area, $limits->memory, $limits->disk, $limits->bytes ) );
		$unset = PrintLimits::given( 3.602879701896397e16, -1, 9.223372036854776e18, PHP_INT_MAX, 1.0e30, 8 );
		self::assertSame( array( 36028797018963968, PHP_INT_MAX, PHP_INT_MAX, PHP_INT_MAX, PHP_INT_MAX, 4 ), array( $unset->width, $unset->height, $unset->area, $unset->memory, $unset->disk, $unset->bytes ) );
		self::assertSame( array( PHP_INT_MAX - 1, 16 ), array( PrintLimits::given( PHP_INT_MAX - 1, 0, 0, 0, 0, 32 )->width, PrintLimits::given( 0, 0, 0, 0, 0, 32 )->bytes ) );
		self::assertSame( PHP_INT_MAX, PrintLimits::given( -0.5, 0, 0, 0, 0, 16 )->width, 'below nothing' );
	}

	public function test_a_side_is_held_to_the_pixel(): void {
		self::assertNull( self::debian( 2625, 9825 )->past( self::layout() ), 'the sheet, to the pixel' );
		self::assertSame( PrintLimit::Side, self::debian( 2624, 9825 )->past( self::layout() ), 'a pixel too wide' );
		self::assertSame( PrintLimit::Side, self::debian( 2625, 9824 )->past( self::layout() ), 'a pixel too tall' );
	}

	// The graphic is an image of its own, turned into its box: placed 10 in wide it is 3,000 by 6,000 pixels, wider than
	// the sheet, and a quarter turn makes it 6,000 by 3,000.
	public function test_the_turned_graphic_is_held_to_the_sides_too(): void {
		$wide = self::layout( 300, 0, 254000 );
		self::assertSame( array( 3000, 6000 ), $wide->box() );
		self::assertNull( self::debian( 3000, 9825 )->past( $wide ) );
		self::assertSame( PrintLimit::Side, self::debian( 2999, 9825 )->past( $wide ) );
		$turned = self::layout( 300, 90, 254000 );
		self::assertSame( array( 6000, 3000 ), $turned->box() );
		self::assertNull( self::debian( 6000, 9825 )->past( $turned ) );
		self::assertSame( PrintLimit::Side, self::debian( 5999, 9825 )->past( $turned ) );
		self::assertSame( PrintLimit::Side, self::debian( 6000, 2999 )->past( self::layout( 300, 90, 254000 ) ), 'too tall for the sheet alone, whatever the graphic' );
	}

	// The sheet, 25,790,625 pixels, and the graphic, 720,000, at 8 bytes each: 212,085,000 bytes together.
	public function test_the_images_must_fit_the_memory_and_the_disk_together(): void {
		$bytes = ( 2625 * 9825 + 600 * 1200 ) * 8;
		self::assertSame( 212085000, $bytes );
		self::assertNull( self::debian( memory: $bytes, disk: 0 )->past( self::layout() ), 'to the byte, in memory' );
		self::assertSame( PrintLimit::Room, self::debian( memory: $bytes - 1, disk: 0 )->past( self::layout() ) );
		self::assertNull( self::debian( memory: 12085000, disk: 200000000 )->past( self::layout() ), 'to the byte, over both' );
		self::assertSame( PrintLimit::Room, self::debian( memory: 12085000, disk: 199999999 )->past( self::layout() ) );
		self::assertSame( PrintLimit::Room, ( new PrintLimits( 16000, 16000, 128000000, $bytes, 0, 9 ) )->past( self::layout() ), 'at more bytes a pixel' );
	}

	// An image of more pixels than the area is kept on the disk, whatever the memory: the sheet's 206,325,000 bytes.
	public function test_an_image_over_the_area_must_fit_the_disk(): void {
		$sheet = 2625 * 9825;
		self::assertNull( self::debian( area: $sheet, memory: 212085000, disk: 0 )->past( self::layout() ), 'at the area, in memory' );
		self::assertSame( PrintLimit::Room, self::debian( area: $sheet - 1, memory: 2 * 212085000, disk: 206324999 )->past( self::layout() ), 'over it, and the disk a byte short' );
		self::assertNull( self::debian( area: $sheet - 1, memory: 2 * 212085000, disk: 206325000 )->past( self::layout() ) );
		self::assertSame( PrintLimit::Room, self::debian( area: 0, memory: 2 * 212085000, disk: 212084999 )->past( self::layout() ), 'both on the disk' );
		self::assertNull( self::debian( area: 0, memory: 0, disk: 212085000 )->past( self::layout() ) );
	}

	// Limits no host set are the largest whole number: the sum of two is still past any file.
	public function test_limits_without_end_refuse_nothing(): void {
		self::assertNull( ( new PrintLimits( PHP_INT_MAX, PHP_INT_MAX, PHP_INT_MAX, PHP_INT_MAX, PHP_INT_MAX, 16 ) )->past( self::layout( 600 ) ) );
	}

	// Site Health asks of a full-size deck's sheet with the graphic fitted over all of it, before any order has one.
	public function test_images_given_by_their_sizes_are_held_the_same_way(): void {
		self::assertSame( array( 5250, 19650 ), PrintLayout::sheet( PrintLimits::DECK[0], PrintLimits::DECK[1], 600, 125 ) );
		self::assertSame( array( 2550, 9750 ), PrintLayout::sheet( PrintLimits::DECK[0], PrintLimits::DECK[1], 300, 0 ), 'with no bleed' );
		self::assertNull( self::debian()->refuses( array( 2625, 9825 ), array( 2625, 9825 ) ) );
		self::assertSame( PrintLimit::Side, self::debian()->refuses( array( 5250, 19650 ), array( 5250, 19650 ) ) );
		self::assertSame( PrintLimit::Room, self::debian( disk: 0 )->refuses( array( 2625, 9825 ), array( 2625, 9825 ) ), 'two sheets, 412,650,000 bytes, in 256 MiB' );
		self::assertNull( self::debian()->refuses(), 'no image is past nothing' );
	}
}
