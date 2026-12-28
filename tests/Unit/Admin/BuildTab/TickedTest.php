<?php
/**
 * A box's value, written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-205: the Build tab's cards turned a stored true into a ticked box each with its own test,
 * beside `Cards::ticked()`.
 */
final class TickedTest extends TestCase {

	public function test_a_box_is_ticked_for_true_alone(): void {
		self::assertSame( array( '1', '', '', '' ), array_map( Cards::ticked( ... ), array( true, '1', 1, null ) ) );
	}

	public function test_no_card_ticks_a_box_by_its_own_test(): void {
		self::assertSame( array(), SourceCode::matching( "/true === \\([^;]*\\?\\? false \\) \\? '1' : ''/" ) );
	}
}
