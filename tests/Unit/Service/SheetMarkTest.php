<?php
/**
 * The byte-order mark a specs sheet is written with.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\SheetMark;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W2-11 (D-3928): the mark was written by the reader and each writer.
 */
final class SheetMarkTest extends TestCase {

	public function test_a_sheet_is_written_with_the_mark_and_read_without_it(): void {
		self::assertSame( "\xEF\xBB\xBFsku,deck_width\n", SheetMark::marked( "sku,deck_width\n" ) );
		self::assertSame( "sku\n", SheetMark::strip( SheetMark::marked( "sku\n" ) ) );
		self::assertSame( "sku\n", SheetMark::strip( "sku\n" ), 'a sheet with no mark is read as it is' );
		self::assertSame( "x\xEF\xBB\xBF", SheetMark::strip( "x\xEF\xBB\xBF" ), 'only a mark first' );
	}
}
