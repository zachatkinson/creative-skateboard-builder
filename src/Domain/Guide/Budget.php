<?php
/**
 * What a budget covers.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Guide;

use function array_keys;

/**
 * Which of the guided start's ready builds a shopper's budget keeps (#134, D-401). Choosing the builds is
 * `ReadyBuilds`'; this only reads their totals against the budget (C-113, D-1442).
 *
 * @since 1.7.0
 */
final class Budget {

	/**
	 * The builds a budget covers, by their place among the builds: each whose total is no more than it, or, where it
	 * covers none, the cheapest alone, the first of two as cheap. Every build where there is no budget.
	 *
	 * @since 1.7.0
	 *
	 * @param list<int> $totals Each build's total, in minor units.
	 * @param int|null  $budget The budget, in minor units, or null for none.
	 * @return list<int>
	 */
	public static function covers( array $totals, ?int $budget ): array {
		if ( null === $budget ) {
			return array_keys( $totals );
		}
		$kept     = array();
		$cheapest = array();
		foreach ( $totals as $at => $total ) {
			if ( $total <= $budget ) {
				$kept[] = $at;
			}
			if ( array() === $cheapest || $total < $totals[ $cheapest[0] ] ) {
				$cheapest = array( $at );
			}
		}
		return array() === $kept ? $cheapest : $kept;
	}
}
