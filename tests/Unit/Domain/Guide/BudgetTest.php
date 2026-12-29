<?php
/**
 * What a budget covers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Guide\Budget;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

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

	/**
	 * The 1.14.0 audit's TDOM-E2: the rule over any totals and budget, a seeded walk (Mt19937, seed 42). Every build the
	 * budget covers is kept, in order; where it covers none, the first of the cheapest alone; a larger budget keeps every
	 * build a smaller one does. In the group `invariant`, which the domain's path coverage and Infection leave out (D-059).
	 */
	#[Group( 'invariant' )]
	public function test_any_budget_keeps_what_it_covers_and_a_larger_one_never_less(): void {
		$random = new Randomizer( new Mt19937( 42 ) );
		for ( $run = 0; $run < 5000; ++$run ) {
			$totals  = array();
			$count   = $random->getInt( 0, 8 );
			for ( $at = 0; $at < $count; ++$at ) {
				$totals[] = $random->getInt( 0, 50000 );
			}
			$budget  = $random->getInt( 0, 50000 );
			$larger  = $random->getInt( $budget, 60000 );
			$kept    = Budget::covers( $totals, $budget );
			$said    = "seed 42, run {$run}: " . implode( ',', $totals ) . " under {$budget}";
			$covered = array_keys( array_filter( $totals, static fn( int $total ): bool => $total <= $budget ) );
			$cheap   = array() === $totals ? array() : array( (int) array_search( min( $totals ), $totals, true ) );
			self::assertSame( array() === $covered ? $cheap : $covered, $kept, $said );
			self::assertSame( array_keys( $totals ), Budget::covers( $totals, null ), $said . ': no budget' );
			if ( array() !== $covered ) {
				self::assertSame( array(), array_diff( $kept, Budget::covers( $totals, $larger ) ), $said . ", against {$larger}" );
			}
		}
	}
}
