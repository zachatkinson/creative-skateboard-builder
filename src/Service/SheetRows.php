<?php
/**
 * A specs sheet's row numbers, as a spreadsheet shows them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A sheet's rows are numbered as a spreadsheet shows them: the heading is row 1, so the first row of parts is row 2.
 * One home, which the plan's outcomes and the failed batch's log ask (the whole service read's W2-8, D-3928).
 *
 * @since 1.13.0
 */
final class SheetRows {

	/**
	 * A row's number.
	 *
	 * @since 1.13.0
	 *
	 * @param int $at The row's place among the parts' rows, from 0.
	 */
	public static function number( int $at ): int {
		return $at + 2;
	}
}
