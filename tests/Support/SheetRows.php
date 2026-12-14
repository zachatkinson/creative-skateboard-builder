<?php
/**
 * The specs sheet's rows as the export writes them, for the tests that read a column back.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * One home for reading an exported sheet's rows by their ID (the duplication gate on the tests, D-2882, D-3511).
 */
final class SheetRows {

	/**
	 * Each row of the sheet but its header, as its cells, by the ID in its first cell.
	 *
	 * @param string $text The sheet, as `SpecExport::text()` writes it.
	 * @return array<string, list<string|null>>
	 */
	public static function byId( string $text ): array {
		$rows = array();
		foreach ( array_slice( explode( "\n", trim( $text ) ), 1 ) as $line ) {
			$cells                      = str_getcsv( $line, ',', '"', '' );
			$rows[ (string) $cells[0] ] = $cells;
		}
		return $rows;
	}
}
