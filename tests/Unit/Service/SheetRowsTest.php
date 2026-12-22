<?php
/**
 * A specs sheet's row numbers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\SheetRows;
use PHPUnit\Framework\TestCase;

/**
 * The whole service read's W2-8 (D-3928): "the heading is row 1" was written in the plan and in the import's log.
 */
final class SheetRowsTest extends TestCase {

	public function test_the_first_row_of_parts_is_row_two(): void {
		self::assertSame( 2, SheetRows::number( 0 ) );
		self::assertSame( 5001, SheetRows::number( 4999 ) );
	}
}
