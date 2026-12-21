<?php
/**
 * A list of rows made a field of its form, through what both this release's Field and the previous one's take.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Form;

use InvalidArgumentException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Makes a list's `Rows` a `Field`: `Field::rows()` with its columns and, from 1.13.0, the list itself, its rows and
 * range words as their text. Until 1.12.0 it replayed the list's edits and table through 1.6.0's thirteen list methods
 * on `Field`, so each release's `Field` had to keep them (D-1900); from 1.13.0 it calls none of them, so 1.14.0, whose
 * previous release is this one, can remove them (the 1.13.0 release audit's ADM-12, D-3899). A request that began on
 * 1.12.0 and still holds that release's `Field` is handed the list's columns alone, as an argument past its own is
 * ignored: its lists draw without their rows and edits in that one request, and the server's form, which the kit
 * draws over and posts through, holds every value (D-830).
 *
 * @since 1.7.0
 */
final class RowsField {

	/**
	 * The list as a field of its form. Each row posts as the list's name with its place and the column's name after
	 * it: `cbuild[guide][0][size]`.
	 *
	 * @since 1.7.0
	 *
	 * @param Rows   $rows  The list.
	 * @param string $name  The input name its rows are posted under.
	 * @param string $label Its label, translated.
	 *
	 * @throws InvalidArgumentException A list that cannot be drawn.
	 */
	public static function of( Rows $rows, string $name, string $label ): Field {
		$said = $rows->toArray();
		if ( isset( $said['range'] ) ) {
			$range = self::map( $said['range'] );
			$rows  = $rows->range(
				self::str( $range['id'] ?? null ),
				self::str( $range['label'] ?? null ),
				self::str( $range['from'] ?? null ),
				self::str( $range['to'] ?? null ),
				self::str( $range['message'] ?? null ),
				array_map( self::str( ... ), self::map( $range['words'] ?? null ) ),
				self::str( $range['separator'] ?? null, '.' )
			);
		}
		$rows = $rows->listed( array_map( static fn( mixed $row ): array => array_map( self::str( ... ), self::map( $row ) ), self::items( $said['rows'] ?? null ) ) );
		return Field::rows( $rows->id, $name, $label, $rows->fields(), $rows->max(), $rows );
	}

	/**
	 * A word the list said, or ''.
	 *
	 * @param mixed  $said     What it said.
	 * @param string $fallback What stands for nothing said.
	 */
	private static function str( mixed $said, string $fallback = '' ): string {
		return is_string( $said ) ? $said : ( is_int( $said ) || is_float( $said ) ? (string) $said : $fallback );
	}

	/**
	 * What the list said under names.
	 *
	 * @param mixed $said What it said.
	 * @return array<string, mixed>
	 */
	private static function map( mixed $said ): array {
		$map = array();
		foreach ( is_array( $said ) ? $said : array() as $key => $value ) {
			$map[ (string) $key ] = $value;
		}
		return $map;
	}

	/**
	 * What the list said, in order.
	 *
	 * @param mixed $said What it said.
	 * @return list<mixed>
	 */
	private static function items( mixed $said ): array {
		return is_array( $said ) ? array_values( $said ) : array();
	}
}
