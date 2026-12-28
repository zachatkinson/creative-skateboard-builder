<?php
/**
 * The Spec tables list's rows, as the admin kit's table reads them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The charts the template is given, as the table's rows, each Delete's question and what its parts lose, and each
 * chart's day as kept, which Read on sorts by (D-1826). Out of `ChartTable::of()`, which read them in place, past the
 * ceiling for a method (gate 27); a class of its own, as `ChartTable` shipped in 1.7.0 (D-1351).
 *
 * @since 1.14.0
 */
final class ChartRows {

	/**
	 * The rows, the questions and the days, each by the chart's ID.
	 *
	 * @since 1.14.0
	 *
	 * @param list<array<string, mixed>> $charts The charts, by name, as ChartList::charts() gives them.
	 * @return array{rows: list<array<string, string>>, asked: array<string, array{question: string, said: string}>, days: array<string, string>}
	 */
	public static function of( array $charts ): array {
		$rows  = array();
		$asked = array();
		$days  = array();
		foreach ( $charts as $chart ) {
			$id     = self::text( $chart['id'] ?? '' );
			$rows[] = array(
				'id'    => $id,
				'maker' => self::text( $chart['name'] ?? '' ),
				'url'   => self::text( $chart['url'] ?? '' ),
				'sizes' => self::text( $chart['sizes'] ?? 0 ),
				'parts' => self::text( $chart['parts'] ?? 0 ),
				'read'  => self::text( $chart['read'] ?? $chart['read_on'] ?? '' ),
			);
			// Read on sorts by the day as kept, not by its words (D-1826).
			$days[ $id ]  = self::text( $chart['read_on'] ?? '' );
			$asked[ $id ] = array(
				'question' => self::text( $chart['question'] ?? '' ),
				'said'     => self::text( $chart['lose'] ?? '' ),
			);
		}
		return array(
			'rows'  => $rows,
			'asked' => $asked,
			'days'  => $days,
		);
	}

	/**
	 * A row's value as words.
	 *
	 * @param mixed $value The value.
	 */
	private static function text( mixed $value ): string {
		return is_scalar( $value ) ? (string) $value : '';
	}
}
