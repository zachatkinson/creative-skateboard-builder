<?php
/**
 * A chart and a size in it, as one text.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Spec;

use function abs;
use function explode;
use function max;

/**
 * A maker's chart's ID and a size in it, with a colon between: what a reading from a chart names, and what the part's
 * chart field posts. They were joined where a reading is made and in the field, and split where they are said and
 * read back (the 1.9.0 release audit's COH-B2-9, D-2348). A size may hold a colon; the chart's ID never does.
 *
 * @since 1.9.0
 */
final class ChartSize {

	/**
	 * The chart and the size as one text.
	 *
	 * @since 1.9.0
	 *
	 * @param int    $table The chart's ID.
	 * @param string $size  The size.
	 */
	public static function of( int $table, string $size ): string {
		return $table . ':' . $size;
	}

	/**
	 * The chart and the size a text names: the chart's ID as a whole number, never negative, and the rest after the
	 * first colon.
	 *
	 * @since 1.9.0
	 *
	 * @param string $named The text.
	 * @return array{table: int, size: string}
	 */
	public static function read( string $named ): array {
		$parts = explode( ':', $named, 2 );
		return array(
			// The least whole number has no positive twin, and abs() answers a float for it (the 1.10.0 audit's ALL-B-7).
			'table' => abs( max( -PHP_INT_MAX, (int) $parts[0] ) ),
			'size'  => $parts[1] ?? '',
		);
	}
}
