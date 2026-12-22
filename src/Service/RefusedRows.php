<?php
/**
 * How many of a file's rows an import refused.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The rows a list of an import's problems is about, each counted once however many problems it has: one count for the
 * Import tab's report and `wp cbuild specs import`, so the two cannot disagree (the 1.13.0 whole read's W6-5, D-3920).
 *
 * @since 1.13.0
 */
final class RefusedRows {

	/**
	 * How many rows the problems are about.
	 *
	 * @since 1.13.0
	 *
	 * @param list<array{row: int}> $refused The problems, each with its row.
	 */
	public static function count( array $refused ): int {
		return count( array_unique( array_column( $refused, 'row' ) ) );
	}
}
