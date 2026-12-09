<?php
/**
 * A typed budget against the ready builds' totals.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Guide\BudgetCover;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-A12 and COH-A13 (D-2336): the guided start scaled the budget to minor units by a loop
 * of its own and worked out "over budget" beside `Budget::covers()`; both are the domain's now.
 */
final class BudgetCoverTest extends TestCase {

	public function test_a_budget_is_read_in_minor_units_and_keeps_what_it_covers(): void {
		self::assertSame(
			array(
				'budget' => 15000,
				'kept'   => array( 0, 2 ),
				'over'   => false,
			),
			BudgetCover::of( array( 12000, 16000, 15000 ), 150, 2 )
		);
		self::assertSame( 150, BudgetCover::of( array( 120 ), 150, 0 )['budget'], 'a currency with no decimals' );
		self::assertSame( array( array( 0 ), false ), array_values( array_slice( BudgetCover::of( array( 15000 ), 150, 2 ), 1 ) ), 'a total of the budget is within it' );
	}

	public function test_a_budget_that_covers_none_keeps_the_cheapest_and_is_over(): void {
		self::assertSame(
			array(
				'budget' => 10000,
				'kept'   => array( 1 ),
				'over'   => true,
			),
			BudgetCover::of( array( 16000, 12000, 12000 ), 100, 2 )
		);
		self::assertSame(
			array(
				'budget' => 10000,
				'kept'   => array(),
				'over'   => false,
			),
			BudgetCover::of( array(), 100, 2 ),
			'no builds, nothing over'
		);
	}

	public function test_no_budget_keeps_every_build_and_none_is_over(): void {
		self::assertSame(
			array(
				'budget' => null,
				'kept'   => array( 0, 1 ),
				'over'   => false,
			),
			BudgetCover::of( array( 16000, 12000 ), null, 2 )
		);
	}
}
