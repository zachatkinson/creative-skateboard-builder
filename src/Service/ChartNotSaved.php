<?php
/**
 * A chart WordPress would not save.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The problem a chart's draft carries where WordPress refused to save it, as a plugin's filter can: the screen keeps
 * the rows as typed and says to try again, and the log says why (the 1.9.0 audit's ALL-E1, D-2378). A class of its
 * own, as 1.8.0's `SpecTableEditor` ships without the code (D-1612).
 *
 * @since 1.9.0
 */
final class ChartNotSaved {

	/**
	 * The problem's code, on the chart's name.
	 *
	 * @since 1.9.0
	 */
	public const string CODE = 'table_not_saved';
}
