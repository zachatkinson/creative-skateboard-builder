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
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Upright;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Decks;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The print file and memory (M20's plan; D-2504, D-3177): GD holds the images it draws the file from at once, each at
 * the bytes a pixel `GdMemory` measured (D-2238). An unturned graphic is resampled straight onto the sheet, so the job
 * holds the original and the sheet, or the sheet and the PNG writer's rows; a turned one holds the original, the graphic
 * at its placed size, the same turned, and the sheet. An 8.5 by 32.5 in deck with its 1/8 in bleed at 300 DPI is about
 * 25.8 megapixels, and with a 30-megapixel original an unturned graphic's job asks 267 MB.
 */
final class PrintMemoryTest extends TestCase {

	/**
	 * A layout of the graphic placed the deck's full width.
	 *
	 * @param int $turn Its turn.
	 * @param int $dpi  The print's DPI.
	 */
	private static function layout( int $turn, int $dpi = 300 ): PrintLayout {
		return Decks::layout( 215900, $turn, $dpi );
	}

	/**
	 * D-3177: an unturned graphic is resampled straight onto the sheet (D-3061), so GD holds the original and the sheet
	 * at five bytes a pixel, or the sheet and the PNG writer's three more, whichever is more; the pixels are said at
	 * `GdMemory`'s nine bytes each, rounded up.
	 *
	 * @param int $turn A turn that leaves it straight.
	 */
	#[DataProvider( 'straight' )]
	public function test_an_unturned_graphic_needs_the_original_and_the_sheet_or_the_sheet_and_the_writers_rows( int $turn ): void {
		$layout = self::layout( $turn );
		self::assertSame( array( 2625, 9825, 2550, 5100 ), array( $layout->width, $layout->height, $layout->artWidth, $layout->artHeight ), '8.5 by 32.5 in and the bleed, at 300' );
		// The original and the sheet: 5 * (20,000,000 + 25,790,625) bytes, 25,439,237 pixels at nine bytes, rounded up.
		self::assertSame( 25439237, PrintMemory::pixels( $layout, new ArtSize( 4000, 5000 ) ) );
		// A small original: the sheet and the writer's rows, 8 * 25,790,625 bytes, 22,925,000 pixels at nine bytes.
		self::assertSame( 22925000, PrintMemory::pixels( $layout, new ArtSize( 100, 100 ) ) );
	}

	/**
	 * @return array<string, array{int}>
	 */
	public static function straight(): array {
		return array(
			'none'        => array( 0 ),
			'a full turn' => array( 360 ),
		);
	}

	/**
	 * D-3177's figures: the 30-megapixel original on the 8.5 by 32.5 in deck asks 267 MB at 300 DPI and 788 MB at
	 * 600 DPI, where 1.10.0 asked 693 MB and 1,998 MB; 1.10.0's benchmarks measured 241 MB and 768 MB.
	 */
	public function test_the_benchmarks_unturned_files_ask_the_lower_figure(): void {
		$art = new ArtSize( 2800, 10714 );
		self::assertSame( 267, PrintMemory::megabytes( PrintMemory::pixels( self::layout( 0, 300 ), $art ) ) );
		self::assertSame( 788, PrintMemory::megabytes( PrintMemory::pixels( self::layout( 0, 600 ), $art ) ) );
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
		// The plan's figure: the 25.8-megapixel sheet and a 30-megapixel original at nine bytes, 502 million bytes, 479 MB
		// as PHP counts.
		self::assertSame( 479, PrintMemory::megabytes( 25790625 + 30000000 ) );
	}

	/**
	 * The memory is sized for the path GD draws: both read whether a layout is upright from one place, `Upright::is()`,
	 * so a full turn is drawn and sized straight, and any other turn turned (the 1.14.0 audit's DOM-7). It covers the
	 * rule and the memory's branch; GD's and ImageMagick's drawing call it, which their integration tests run.
	 */
	public function test_the_memory_and_the_drawing_read_upright_from_one_place(): void {
		self::assertTrue( Upright::is( 0 ) );
		self::assertTrue( Upright::is( 360 ) );
		self::assertFalse( Upright::is( 90 ) );
		self::assertFalse( Upright::is( 359 ) );
		self::assertSame( PrintMemory::pixels( self::layout( 0 ), new ArtSize( 4000, 5000 ) ), PrintMemory::pixels( self::layout( 360 ), new ArtSize( 4000, 5000 ) ) );
		self::assertSame( array(), array_values( array_filter( array( 'Domain/Graphic/PrintMemory.php', 'Adapter/GdPrintSheet.php', 'Adapter/ImagickPrintSheet.php' ), static fn( string $file ): bool => str_contains( (string) file_get_contents( dirname( __DIR__, 4 ) . '/src/' . $file ), '% 360' ) ) ) );
	}
}
