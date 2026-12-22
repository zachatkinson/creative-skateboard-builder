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
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3): the print file sits beside the graphic, named by its token, its
 * line and its type, so the graphic's removal removes it too (D-2207, D-2685).
 */
final class PrintFileTest extends TestCase {

	private const string TOKEN = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

	// A4's audit, F1 (D-2685): a graphic held by two orders, or two lines, is placed on each line's own deck, so each
	// line's print file is its own, named by the line too; one line's file never takes the place of another's.
	public function test_the_print_file_is_named_by_the_token_the_line_and_the_type_and_png_for_any_other_type(): void {
		self::assertSame( self::TOKEN . '.print.7.png', PrintFile::name( self::TOKEN, 'png', 7 ) );
		self::assertSame( self::TOKEN . '.print.7.jpg', PrintFile::name( self::TOKEN, 'jpeg', 7 ) );
		self::assertSame( self::TOKEN . '.print.12.png', PrintFile::name( self::TOKEN, 'tiff', 12 ), 'a type stored wrong' );
		self::assertNotSame( PrintFile::name( self::TOKEN, 'png', 7 ), PrintFile::name( self::TOKEN, 'png', 8 ), 'each line its own' );
	}

	public function test_every_name_a_lines_print_file_may_have_is_listed(): void {
		self::assertSame( array( self::TOKEN . '.print.7.png', self::TOKEN . '.print.7.jpg' ), PrintFile::names( self::TOKEN, 7 ) );
	}

	// A4's audit, A-2 (D-2685): a print file is a file of its graphic's, so the sweep and every deletion by token find it.
	public function test_a_print_files_name_gives_its_graphics_token_and_nothing_else_does(): void {
		self::assertSame( self::TOKEN, PrintFile::of( self::TOKEN . '.print.7.png' ) );
		self::assertSame( self::TOKEN, PrintFile::of( self::TOKEN . '.print.123456.jpg' ) );
		foreach ( array( self::TOKEN . '.print.png', self::TOKEN . '.print.0.png', self::TOKEN . '.print.07.png', self::TOKEN . '.print.7.gif', self::TOKEN . '.print.7.png.php', 'x' . self::TOKEN . '.print.7.png', 'AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA.print.7.png', self::TOKEN . '.print.-7.png', self::TOKEN . ".print.7.png\n" ) as $name ) {
			self::assertNull( PrintFile::of( $name ), $name );
		}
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

	/**
	 * The 1.13.0 release audit's DOM-8: the print file's types are listed as the setting's choices and as `ENDINGS`'
	 * keys, and a type in one alone would fall back to a PNG's name silently. A test holds the lists together, and
	 * each ending to `PRINTED`'s pattern.
	 */
	public function test_each_type_the_setting_offers_has_its_own_ending_and_no_other(): void {
		self::assertSame( PrintSettings::CHOICES[ PrintSettings::TYPE_KEY ], array_keys( PrintFile::ENDINGS ) );
		foreach ( PrintFile::ENDINGS as $type => $ending ) {
			self::assertMatchesRegularExpression( '/\A' . PrintFile::PRINTED . '\z/', '.print.7.' . $ending, $type );
		}
	}
}
