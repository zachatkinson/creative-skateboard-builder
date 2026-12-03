<?php
/**
 * What a budget covers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Guide\Budget;
use PHPUnit\Framework\TestCase;

/**
 * A shopper's budget keeps the ready builds it covers, or the cheapest where it covers none (D-401, C-113).
 */
final class BudgetTest extends TestCase {

	public function test_a_budget_keeps_the_builds_it_covers_or_the_cheapest_where_it_covers_none(): void {
		self::assertSame( array( 0, 1, 2 ), Budget::covers( array( 15000, 20000, 30000 ), null ), 'no budget, every build' );
		self::assertSame( array( 0, 1 ), Budget::covers( array( 15000, 20000, 30000 ), 20000 ), 'a build at the budget is in it' );
		self::assertSame( array( 0 ), Budget::covers( array( 15000, 20000, 30000 ), 19999 ) );
		self::assertSame( array( 1 ), Budget::covers( array( 15000, 12000 ), 10000 ), 'none in it: the cheapest alone' );
		self::assertSame( array(), Budget::covers( array(), 10000 ), 'no builds, none' );
		self::assertSame( array( 0 ), Budget::covers( array( 15000, 20000 ), 0 ), 'a budget of nothing: the cheapest' );
		self::assertSame( array( 0 ), Budget::covers( array( 15000, 15000 ), 100 ), 'of two as cheap, the first' );
	}
}
