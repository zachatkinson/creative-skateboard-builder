<?php
/**
 * PrintFile.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3): the print file sits beside the graphic, named by its token and
 * its type, so the graphic's removal removes it too (D-2207).
 */
final class PrintFileTest extends TestCase {

	private const string TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	public function test_the_print_file_is_named_by_the_token_and_the_type_and_png_for_any_other_type(): void {
		self::assertSame( self::TOKEN . '.print.png', PrintFile::name( self::TOKEN, 'png' ) );
		self::assertSame( self::TOKEN . '.print.jpg', PrintFile::name( self::TOKEN, 'jpeg' ) );
		self::assertSame( self::TOKEN . '.print.png', PrintFile::name( self::TOKEN, 'tiff' ), 'a type stored wrong' );
	}

	public function test_every_name_the_print_file_may_have_is_listed_for_its_removal(): void {
		self::assertSame( array( self::TOKEN . '.print.png', self::TOKEN . '.print.jpg' ), PrintFile::names( self::TOKEN ) );
	}

	public function test_the_most_a_print_file_may_take_is_four_bytes_a_pixel_and_room_for_its_headers(): void {
		$line = GraphicLine::read(
			array(
				'token'  => self::TOKEN,
				'kit'    => 1,
				'deck'   => 2,
				'at'     => '0,0,215900,0',
				'dpi'    => 300,
				'width'  => 215900,
				'length' => 812800,
			)
		);
		self::assertNotNull( $line );
		$layout = PrintLayout::of( $line, new ArtSize( 2550, 9600 ), 300, 125 );
		self::assertNotNull( $layout );
		self::assertSame( 101_653_036, PrintFile::most( $layout ), '2,625 by 9,675 pixels at 4 bytes each, and 64 KiB for the headers and the sRGB profile (D-2550)' );
	}
}
