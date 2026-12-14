<?php
/**
 * The print file's memory under GD.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GdMemory;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Placement;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintMemory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The print file and memory (M20's plan; D-2504): GD holds every image it draws the file from at once, the original
 * decoded, the graphic at its placed size, the same turned where it is turned, and the sheet, each at the bytes a pixel
 * `GdMemory` measured (D-2238). An 8.5 by 32.5 in deck with its 1/8 in bleed at 300 DPI is about 25.8 megapixels, and
 * with a 30-megapixel original the job needs about 500 million bytes.
 */
final class PrintMemoryTest extends TestCase {

	private static function layout( int $turn, int $dpi = 300, int $width = 215900, int $length = 825500, int $placed = 215900 ): PrintLayout {
		$layout = PrintLayout::of( new GraphicLine( str_repeat( 'a', 32 ), 1, 2, new Placement( 0, 0, $placed, $turn ), 300, $width, $length ), new ArtSize( 2000, 4000 ), $dpi, 125 );
		self::assertNotNull( $layout );
		return $layout;
	}

	public function test_an_unturned_graphic_needs_the_original_the_placed_graphic_and_the_sheet(): void {
		$layout = self::layout( 0 );
		self::assertSame( array( 2625, 9825, 2550, 5100 ), array( $layout->width, $layout->height, $layout->artWidth, $layout->artHeight ), '8.5 by 32.5 in and the bleed, at 300' );
		self::assertSame( 2000 * 4000 + 2550 * 5100 + 2625 * 9825, PrintMemory::pixels( $layout, new ArtSize( 2000, 4000 ) ) );
	}

	/**
	 * @return array<string, array{int, int, int}>
	 */
	public static function turns(): array {
		return array(
			'a quarter'               => array( 90, 5100, 2550 ),
			'a half'                  => array( 180, 2550, 5100 ),
			'three quarters'          => array( 270, 5100, 2550 ),
			'an eighth: its diagonal' => array( 45, 5410, 5410 ),
			'a degree'                => array( 1, 2639, 5144 ),
			'a full turn is none'     => array( 360, 0, 0 ),
		);
	}

	/**
	 * GD's `imagerotate()` makes a new image the turned graphic's box, |w cos| + |h sin| by |w sin| + |h cos|, rounded up.
	 */
	#[DataProvider( 'turns' )]
	public function test_a_turned_graphic_needs_its_turned_box_besides( int $turn, int $across, int $along ): void {
		$layout = self::layout( $turn );
		self::assertSame( 2000 * 4000 + 2550 * 5100 + $across * $along + 2625 * 9825, PrintMemory::pixels( $layout, new ArtSize( 2000, 4000 ) ) );
	}

	/**
	 * The turned box is rounded to a millionth before it is rounded up: a side five millionths past a whole number takes
	 * the next, one a ten-millionth past is the whole number, the float noise a quarter turn's cosine leaves.
	 *
	 * @return array<string, array{int, int, int, int, int, int, int}>
	 */
	public static function edges(): array {
		return array(
			'along, five millionths past 2398'  => array( 11, 191600, 1770, 2263, 2003, 2604, 2399 ),
			'across, a ten-millionth past 3266' => array( 40, 189000, 2169, 2232, 2421, 3266, 3290 ),
			'across, three millionths past 2695' => array( 41, 198100, 1210, 2340, 1416, 2696, 2604 ),
			'along, a ten-millionth past 3266'  => array( 50, 189000, 2169, 2232, 2421, 3290, 3266 ),
		);
	}

	#[DataProvider( 'edges' )]
	public function test_a_turned_side_a_hair_past_a_whole_number_is_rounded_to_a_millionth_first( int $turn, int $placed, int $height, int $width, int $tall, int $across, int $along ): void {
		$art    = new ArtSize( 2000, $height );
		$layout = PrintLayout::of( new GraphicLine( str_repeat( 'a', 32 ), 1, 2, new Placement( 0, 0, $placed, $turn ), 300, 215900, 825500 ), $art, 300, 125 );
		self::assertNotNull( $layout );
		self::assertSame( array( $width, $tall ), array( $layout->artWidth, $layout->artHeight ) );
		self::assertSame( 2000 * $height + $width * $tall + $across * $along + $layout->width * $layout->height, PrintMemory::pixels( $layout, $art ) );
	}

	public function test_the_megabytes_are_the_pixels_at_gds_bytes_each_rounded_up(): void {
		self::assertSame( 9, GdMemory::BYTES_PER_PIXEL );
		self::assertSame( 1, PrintMemory::megabytes( 1 ) );
		self::assertSame( 9, PrintMemory::megabytes( 1048576 ) );
		self::assertSame( 10, PrintMemory::megabytes( 1048577 ) );
		self::assertSame( 0, PrintMemory::megabytes( 0 ) );
		// The plan's figure: the 25.8-megapixel sheet and a 30-megapixel original, 502 million bytes, 479 MB as PHP counts.
		$layout = self::layout( 0, 300 );
		self::assertSame( 479, PrintMemory::megabytes( PrintMemory::pixels( $layout, new ArtSize( 5000, 6000 ) ) - 2550 * 5100 ) );
	}
}
