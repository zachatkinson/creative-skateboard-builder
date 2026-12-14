<?php
/**
 * A problem with a cell of a spec sheet, or of a part's fields as staff save them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A problem as the spec sheet's import and the Part specs panel read it: the column or field's key, the code and what
 * it held. `SpecRow`, `PackColumn` and `LayerColumn` built it, and `SpecWriter` four times inline (the 1.11.0 audit's
 * ALL-C-7, D-3336). A class of its own, as they are older than 1.11.0 (D-1351).
 *
 * @since 1.11.0
 */
final class ImportProblem {

	/**
	 * A cell's or a field's problem.
	 *
	 * @since 1.11.0
	 *
	 * @param string $key  The column or the field.
	 * @param string $code The code.
	 * @param string $text What it held.
	 * @return array{key: string, code: string, text: string}
	 */
	public static function of( string $key, string $code, string $text ): array {
		return array(
			'key'  => $key,
			'code' => $code,
			'text' => $text,
		);
	}
}
