<?php
/**
 * What a shopper's budget keeps of the guided start's ready builds, from the whole amount they typed.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Guide;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\MinorUnits;

/**
 * The budget a shopper types is a whole amount of the shop's currency; the builds' totals are in its minor units. This
 * reads one against the other: the budget in minor units, the builds it keeps (`Budget::covers()`), and whether what
 * it keeps is over it, as the cheapest alone is where it covers none (the 1.9.0 release audit's COH-A12 and COH-A13,
 * D-2336). A class of its own, as `Budget` shipped in 1.8.0 takes no new static method (D-1612).
 *
 * @since 1.9.0
 */
final class BudgetCover {

	/**
	 * The budget in minor units, the builds it keeps by their place, and whether those are over it.
	 *
	 * @since 1.9.0
	 *
	 * @param list<int> $totals   Each build's total, in minor units.
	 * @param int|null  $whole    The budget, a whole amount of the currency, or null for none.
	 * @param int       $decimals The currency's decimals.
	 * @return array{budget: int|null, kept: list<int>, over: bool}
	 *
	 * @throws InvalidMoney When the budget is more minor units than an integer holds (`MinorUnits::from()`).
	 */
	public static function of( array $totals, ?int $whole, int $decimals ): array {
		$budget = null === $whole ? null : MinorUnits::from( (string) $whole, $decimals );
		$kept   = Budget::covers( $totals, $budget );
		return array(
			'budget' => $budget,
			'kept'   => $kept,
			'over'   => null !== $budget && array() !== $kept && $totals[ $kept[0] ] > $budget,
		);
	}
}
