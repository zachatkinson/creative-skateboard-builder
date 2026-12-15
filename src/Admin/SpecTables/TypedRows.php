<?php
/**
 * A chart's rows as its form shows them and as the form posts them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\SpecTables;

use CreativeBranding\SkateboardBuilder\Admin\Labels;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKind;
use CreativeBranding\SkateboardBuilder\Domain\Spec\TableRow;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Turns a chart's rows into text as a person types them, each a size, a source, a day and its figures: from the
 * chart, with blank rows after, and from what the form posted, each field sanitised.
 *
 * @phpstan-type Typed array{size: string, source: string, read_on: string, specs: array<string, string>}
 *
 * @since 1.7.0 From 1.5.0 to 1.6.0, `SpecTablesScreen::rows()` and `row()`.
 */
final class TypedRows {

	/**
	 * The blank rows the form shows after a chart's own, for sizes to add with no script.
	 */
	public const int BLANK = 3;

	/**
	 * A chart's rows, each figure as a person types it, and blank ones after.
	 *
	 * @since 1.7.0
	 *
	 * @param list<TableRow> $stored The chart's rows.
	 * @return list<Typed>
	 */
	public static function of( array $stored ): array {
		$rows = array();
		foreach ( $stored as $row ) {
			$specs = array();
			foreach ( $row->values as $name => $value ) {
				$key            = SpecKey::tryFrom( $name );
				$specs[ $name ] = null !== $key && SpecKind::Measure === $key->kind() ? Labels::typed( $value ) : $value;
			}
			$rows[] = self::typed( $row->size, $row->source, $row->readOn, $specs );
		}
		for ( $blank = 0; $blank < self::BLANK; $blank++ ) {
			$rows[] = self::typed( '', '', '', array() );
		}
		return $rows;
	}

	/**
	 * The rows the form posted, each field text, each figure one the spec names.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $sent What the form posted as its rows, unslashed.
	 * @return list<Typed>
	 */
	public static function sent( mixed $sent ): array {
		$rows = array();
		foreach ( is_array( $sent ) ? $sent : array() as $row ) {
			$row   = is_array( $row ) ? $row : array();
			$specs = array();
			foreach ( is_array( $row['specs'] ?? null ) ? $row['specs'] : array() as $key => $value ) {
				if ( is_string( $key ) && null !== SpecKey::tryFrom( $key ) ) {
					$specs[ $key ] = self::text( $value );
				}
			}
			$rows[] = self::typed( self::text( $row['size'] ?? null ), self::text( $row['source'] ?? null ), self::text( $row['read_on'] ?? null ), $specs );
		}
		return $rows;
	}

	/**
	 * A field as text, sanitised; '' for anything but a string.
	 *
	 * @param mixed $value What was sent.
	 */
	private static function text( mixed $value ): string {
		return is_string( $value ) ? sanitize_text_field( $value ) : '';
	}

	/**
	 * A row.
	 *
	 * @param string                $size   Its size.
	 * @param string                $source Its source.
	 * @param string                $day    The day it was read.
	 * @param array<string, string> $specs  Its figures, by key.
	 * @return Typed
	 */
	private static function typed( string $size, string $source, string $day, array $specs ): array {
		return array(
			'size'    => $size,
			'source'  => $source,
			'read_on' => $day,
			'specs'   => $specs,
		);
	}
}
