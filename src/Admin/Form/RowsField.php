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
 * Makes a list's `Rows` a `Field` with 1.6.0's own calls: `Field::rows()` with its columns, then each of the list's
 * edits and table, in the order the list holds them. A request that began on 1.6.0 may have loaded that release's
 * `Field`, which knows no `Rows`; through these calls this release's screens draw with either (D-208, D-1614).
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
		$said  = $rows->toArray();
		$field = Field::rows( $rows->id, $name, $label, $rows->fields(), is_int( $said['max'] ?? null ) ? $said['max'] : 0 );
		if ( isset( $said['carried'] ) ) {
			$field = $field->carries( self::strings( $said['carried'] ) );
		}
		if ( isset( $said['range'] ) ) {
			$range = self::map( $said['range'] );
			$words = self::map( $range['words'] ?? null );
			$field = $field->range(
				self::str( $range['id'] ?? null ),
				self::str( $range['label'] ?? null ),
				self::str( $range['from'] ?? null ),
				self::str( $range['to'] ?? null ),
				self::str( $range['message'] ?? null ),
				array_map( self::str( ... ), $words ),
				self::str( $range['separator'] ?? null, '.' )
			);
		}
		$field = self::table( self::edits( $field, $rows->edits()->toArray() ), $rows->table()->toArray() );
		return $field->listed( array_map( static fn( mixed $row ): array => array_map( self::str( ... ), self::map( $row ) ), self::items( $said['rows'] ?? null ) ) );
	}

	/**
	 * The field with the list's edits, in the order the list holds them.
	 *
	 * @param Field                $field The list's field.
	 * @param array<string, mixed> $said  What `RowEdits` says.
	 */
	private static function edits( Field $field, array $said ): Field {
		foreach ( $said as $key => $value ) {
			$was   = self::map( $value );
			$field = match ( $key ) {
				'words'    => $field->words( self::str( $was['add'] ?? null ), self::str( $was['edit'] ?? null ), self::str( $was['empty'] ?? null ), self::str( $was['full'] ?? null ) ),
				'moved'    => true === ( $said['fixed'] ?? false ) ? $field->fixed( self::str( $value ) ) : $field->ordered( self::str( $value ) ),
				'distinct' => $field->distinct( self::strings( $was['columns'] ?? null ), self::str( $was['message'] ?? null ) ),
				default    => $field,
			};
		}
		return $field;
	}

	/**
	 * The field with the list's table, in the order the list holds it.
	 *
	 * @param Field                $field The list's field.
	 * @param array<string, mixed> $said  What `RowsTable` says.
	 */
	private static function table( Field $field, array $said ): Field {
		foreach ( $said as $key => $value ) {
			$was   = self::map( $value );
			$field = match ( $key ) {
				'narrow'  => $field->narrow( self::str( $was['title'] ?? null ), self::strings( $was['columns'] ?? null ) ),
				'titled'  => $field->titled( self::str( $was['title'] ?? null ) ),
				'headed'  => $field->headed( array_map( self::str( ... ), $was ) ),
				'figures' => $field->figures( self::strings( $value ) ),
				'linking' => $field->linking( self::strings( $value ) ),
				'compact' => $field->compact(),
				default   => $field,
			};
		}
		return $field;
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
	 * Words the list said, in order.
	 *
	 * @param mixed $said What it said.
	 * @return list<string>
	 */
	private static function strings( mixed $said ): array {
		return array_values( array_map( self::str( ... ), self::items( $said ) ) );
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
