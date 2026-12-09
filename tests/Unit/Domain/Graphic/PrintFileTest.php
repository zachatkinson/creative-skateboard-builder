<?php
/**
 * PrintFile.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;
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
}
