<?php
/**
 * How many parts name each maker's chart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The parts that name a maker's chart in their own Part specs, which lose the chart's figures when it is deleted
 * (D-641, D-654).
 *
 * @since 1.5.0
 */
interface ChartNames {

	/**
	 * How many parts name each chart asked for, by the chart's ID: each product and each variation that names it
	 * itself, once, and none in the trash. A variation that names no chart and takes its product's is its product's.
	 *
	 * @since 1.5.0
	 *
	 * @param int ...$charts Spec table IDs.
	 * @return array<int, int> Parts, by spec table ID; a chart no part names is not there.
	 */
	public function partsByChart( int ...$charts ): array;
}
