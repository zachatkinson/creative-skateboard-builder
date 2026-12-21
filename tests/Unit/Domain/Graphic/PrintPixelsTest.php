<?php
/**
 * PrintPixels.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintPixels;
use PHPUnit\Framework\TestCase;

/**
 * A length at a resolution, in pixels, for the print file and for the least size of a sharp print (the M23 audit's F3,
 * D-4012): one conversion, the domain's.
 */
final class PrintPixelsTest extends TestCase {

	public function test_a_length_at_a_resolution_is_its_inches_times_the_dots_an_inch(): void {
		self::assertSame( 1650.0, (float) PrintPixels::exact( 209550, 200 ), 'an 8.25 in deck at 200 DPI' );
		self::assertSame( 1620.0, (float) PrintPixels::exact( 205740, 200 ) );
		self::assertSame( 100.0, (float) PrintPixels::exact( 25400 * 1000, 100, 1000 ), 'a length carried at a scale' );
		self::assertSame( 0.5, PrintPixels::exact( 127, 100 ), 'not rounded' );
	}

	// #378 (D-3824): the deck's cut line at the sharp line, 200 DPI, each side rounded up to 50 pixels.
	public function test_the_least_for_a_sharp_print_is_each_side_at_the_sharp_line_rounded_up_to_50(): void {
		self::assertSame( array( 1650, 6400 ), PrintPixels::sharp( 209550, 812800 ), 'the 8.25 in deck, 32 in long: whole' );
		self::assertSame( array( 1650, 6450 ), PrintPixels::sharp( 205740, 812801 ), '1,620 and a hair over 6,400 round up' );
		self::assertSame( array( 1650, 6400 ), PrintPixels::sharp( 205740 + 254 * 2, 812800 - 254 * 20 + 1 ), '1,624 and 6,360.01 round up' );
		self::assertSame( array( 0, 50 ), PrintPixels::sharp( 0, 1 ) );
	}
}
