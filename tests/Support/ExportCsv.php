<?php
/**
 * The spec export's CSV, read back.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * One reader of the export's lines, as the import reads them (no escape character), where three tests wrote the loop
 * four times (the 1.11.0 audit's ALL-L3-12).
 */
final class ExportCsv {

	/**
	 * A line's cells.
	 *
	 * @param string $line One line of the export.
	 * @return list<string>
	 */
	public static function cells( string $line ): array {
		return array_map( 'strval', str_getcsv( $line, ',', '"', '' ) );
	}

	/**
	 * The export's rows after its header, each by its first cell, the part's id.
	 *
	 * @param string $csv The export's text.
	 * @return array<string, list<string>>
	 */
	public static function rows( string $csv ): array {
		$rows = array();
		foreach ( array_slice( explode( "\n", trim( $csv ) ), 1 ) as $line ) {
			$cells             = self::cells( $line );
			$rows[ $cells[0] ] = $cells;
		}
		return $rows;
	}
}
