<?php
/**
 * A problem with a chart typed on the Spec tables screen.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A chart's problem as the Spec tables screen reads it: the row from 1, 0 for the table, the field and the code.
 * `SpecTableEditor` and `TypedChart` each built it in a private static of the same body (the 1.11.0 audit's ALL-C-7,
 * D-3336). A class of its own, as both are older than 1.11.0 (D-1351).
 *
 * @since 1.11.0
 */
final class ChartProblem {

	/**
	 * A chart's problem.
	 *
	 * @since 1.11.0
	 *
	 * @param int    $row   The row, from 1; 0 for the table.
	 * @param string $field The field.
	 * @param string $code  The code.
	 * @return array{row: int, field: string, code: string}
	 */
	public static function of( int $row, string $field, string $code ): array {
		return array(
			'row'   => $row,
			'field' => $field,
			'code'  => $code,
		);
	}
}
