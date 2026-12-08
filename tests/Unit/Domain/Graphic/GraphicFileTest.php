<?php
/**
 * A graphic's files' names.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicFile;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

/**
 * COH-A1 and PERF-3 of the 1.9.0 release audit (D-2296, D-2297): one owner of a graphic's names, its print file's and
 * its display copy's, WebP first and its own type where WebP cannot be written.
 */
final class GraphicFileTest extends TestCase {

	private const TOKEN = 'abcdefabcdefabcdefabcdefabcdef12';

	public function test_the_print_file_and_the_copies_are_named_from_the_token_and_the_type(): void {
		self::assertSame( self::TOKEN . '.jpg', GraphicFile::printed( self::TOKEN, GraphicType::Jpeg ) );
		self::assertSame(
			array(
				'image/webp' => self::TOKEN . '-view.webp',
				'image/png'  => self::TOKEN . '-view.png',
			),
			GraphicFile::views( self::TOKEN, GraphicType::Png )
		);
		self::assertSame( array( self::TOKEN . '.png', self::TOKEN . '-view.webp', self::TOKEN . '-view.png' ), GraphicFile::all( self::TOKEN, GraphicType::Png ), 'a list, the print file first' );
		self::assertSame( array( 1600, 'image/webp' ), array( GraphicFile::VIEW_SIDE, GraphicFile::VIEW_TYPE ) );
	}

	public function test_a_graphic_names_its_files_as_the_names_owner_does(): void {
		$graphic = new Graphic( self::TOKEN, 'user:1', GraphicType::Jpeg, 10, 10, 100, new DateTimeImmutable( '@0' ), 0 );
		self::assertSame( GraphicFile::printed( self::TOKEN, GraphicType::Jpeg ), $graphic->fileName() );
		self::assertSame( GraphicFile::views( self::TOKEN, GraphicType::Jpeg ), $graphic->views() );
		self::assertSame( GraphicFile::all( self::TOKEN, GraphicType::Jpeg ), $graphic->files() );
	}
}
