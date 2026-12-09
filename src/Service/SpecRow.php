<?php
/**
 * What a row of a specs file asks of the part it names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads one row of a specs import against what its part holds: which part it names, what is wrong with that, which
 * chart and size it asks for, and what it would change (M17's L2-23, D-1192). `SpecImport::plan()` puts the rows
 * together; the codes are `SpecImport`'s.
 *
 * @since 1.7.0
 */
final class SpecRow {

	/**
	 * A cell of a row, or null where the file has no such column.
	 *
	 * @param ImportState  $state  The import.
	 * @param list<string> $row    The row.
	 * @param string       $column The column.
	 *
	 * @since 1.7.0
	 */
	public static function cell( ImportState $state, array $row, string $column ): ?string {
		return isset( $state->columns[ $column ] ) ? ( $row[ $state->columns[ $column ] ] ?? '' ) : null;
	}

	/**
	 * What is wrong with the part a row names: no key, a key twice, no such part, or another SKU than the ID's.
	 *
	 * @param ImportState                                                                                    $state The import.
	 * @param list<string>                                                                                   $row  The row.
	 * @param string                                                                                         $key   Its key.
	 * @param int                                                                                            $often How many rows have the key.
	 * @param array{sku: string, name: string, fields: array<string, string>, table: int, size: string}|null $now What the part holds, null for none.
	 * @return list<array{key: string, code: string, text: string}>
	 *
	 * @since 1.7.0
	 */
	public static function matched( ImportState $state, array $row, string $key, int $often, ?array $now ): array {
		$problems = array();
		if ( '' === $key ) {
			$problems[] = self::problem( $state->key, SpecImport::KEY_MISSING, (string) self::cell( $state, $row, $state->key ) );
		} elseif ( $often > 1 ) {
			$problems[] = self::problem( $state->key, SpecImport::KEY_TWICE, $key );
		} elseif ( null === $now ) {
			$problems[] = self::problem( $state->key, SpecImport::PART_MISSING, $key );
		}
		$sku = self::cell( $state, $row, SpecSheet::SKU ) ?? '';
		if ( null !== $now && SpecSheet::ID === $state->key && '' !== $sku && $sku !== $now['sku'] ) {
			$problems[] = self::problem( SpecSheet::SKU, SpecImport::SKU_MISMATCH, $sku );
		}
		return $problems;
	}

	/**
	 * The chart and size a row asks for, null where it names neither, and what is wrong with a chart named by a name
	 * no chart has or more than one has. A blank chart cell clears the chart.
	 *
	 * @param ImportState                                                                               $state  The import.
	 * @param list<string>                                                                              $row    The row.
	 * @param array{sku: string, name: string, fields: array<string, string>, table: int, size: string} $now What the part holds.
	 * @param array<int, array{name: string, table: mixed}>                                             $charts The charts, by ID.
	 * @return array{0: array{table: int, size: string}|null, 1: list<array{key: string, code: string, text: string}>}
	 *
	 * @since 1.7.0
	 */
	public static function asking( ImportState $state, array $row, array $now, array $charts ): array {
		$chart    = self::cell( $state, $row, SpecSheet::TABLE );
		$size     = self::cell( $state, $row, SpecSheet::SIZE );
		$table    = $now['table'];
		$problems = array();
		if ( null !== $chart && '' !== $chart ) {
			$found = array_keys( array_filter( $charts, static fn( array $one ): bool => ChartNames::same( $one['name'], $chart ) ) );
			$table = 1 === count( $found ) ? $found[0] : $now['table'];
			if ( 1 !== count( $found ) ) {
				$problems[] = self::problem( SpecSheet::TABLE, array() === $found ? SpecImport::TABLE_UNKNOWN : SpecImport::TABLE_TWICE, $chart );
			}
		} elseif ( '' === $chart ) {
			$table = 0;
		}
		$asking = null === $chart && null === $size ? null : array(
			'table' => $table,
			'size'  => $size ?? $now['size'],
		);
		return array( $asking, $problems );
	}

	/**
	 * What a draft changes of a part: each spec, the chart and the size.
	 *
	 * @param array{sku: string, name: string, fields: array<string, string>, table: int, size: string} $now What the part holds.
	 * @param SpecDraft                                                                                 $draft  The draft.
	 * @param array<int, array{name: string, table: mixed}>                                             $charts The charts, by ID.
	 * @return list<array{key: string, from: string, to: string}>
	 *
	 * @since 1.7.0
	 */
	public static function changes( array $now, SpecDraft $draft, array $charts ): array {
		$changes = array();
		foreach ( array_unique( array( ...array_keys( $now['fields'] ), ...array_keys( $draft->fields ) ) ) as $spec ) {
			$was = $now['fields'][ $spec ] ?? '';
			$is  = $draft->fields[ $spec ] ?? '';
			if ( $was !== $is ) {
				$changes[] = self::change( (string) $spec, $was, $is );
			}
		}
		if ( $draft->table !== $now['table'] ) {
			$changes[] = self::change( SpecSheet::TABLE, $charts[ $now['table'] ]['name'] ?? '', $charts[ $draft->table ]['name'] ?? '' );
		}
		if ( $draft->size !== $now['size'] ) {
			$changes[] = self::change( SpecSheet::SIZE, $now['size'], $draft->size );
		}
		return $changes;
	}

	/**
	 * A key cell as rows are matched by it: an ID as its number, a SKU as it is, and '' for a cell that is neither.
	 *
	 * @param string $text   The cell.
	 * @param string $column The key column.
	 *
	 * @since 1.7.0
	 */
	public static function key( string $text, string $column ): string {
		if ( SpecSheet::SKU === $column ) {
			return $text;
		}
		return ctype_digit( $text ) ? ltrim( $text, '0' ) : '';
	}

	/**
	 * A problem.
	 *
	 * @param string $key  The column.
	 * @param string $code The code.
	 * @param string $text What the cell held.
	 * @return array{key: string, code: string, text: string}
	 */
	private static function problem( string $key, string $code, string $text ): array {
		return array(
			'key'  => $key,
			'code' => $code,
			'text' => $text,
		);
	}

	/**
	 * A change.
	 *
	 * @param string $key  The column.
	 * @param string $from What the part holds.
	 * @param string $to   What it would hold.
	 * @return array{key: string, from: string, to: string}
	 *
	 * @since 1.7.0
	 */
	public static function change( string $key, string $from, string $to ): array {
		return array(
			'key'  => $key,
			'from' => $from,
			'to'   => $to,
		);
	}
}
