<?php
/**
 * BoardSheets.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Order;

use CreativeBranding\SkateboardBuilder\Order\BoardSheets;
use CreativeBranding\SkateboardBuilder\Support\Sheets;
use CreativeBranding\SkateboardBuilder\Tests\Support\BuildsInline;
use PHPUnit\Framework\TestCase;

/**
 * The 1.13.0 audit's W4-18 (D-3917): the Build box and the assembly ticket draw the order's board with the layers'
 * placement first, then the board's own rules (D-3340), from one pair. The unit suite's plugin folder has nothing built
 * in it, so the test writes the two built sheets through `BuildsInline`, as `InlineTest` does, and removes them, with the folders it made.
 */
final class BoardSheetsTest extends TestCase {

	use BuildsInline;

	protected function tearDown(): void {
		$this->unbuilt();
		parent::tearDown();
	}

	public function test_the_boards_sheets_are_the_placement_then_the_boards_own(): void {
		foreach ( array( Sheets::BOARD_LAYER => '.layer{}', Sheets::ORDER_BOARD => '.board{}' ) as $sheet => $rules ) {
			$this->built( $sheet, $rules );
		}

		self::assertSame( '.layer{}.board{}', BoardSheets::text() );
	}
}
