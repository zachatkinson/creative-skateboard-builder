<?php
/**
 * A specs sheet read into rows.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\PartSpecs;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads a specs sheet's text into the rows of an import that waits to be confirmed, or says why it cannot: its size,
 * its encoding, its rows and its columns, and which product each SKU names, asked once (the cohesion review's C-45,
 * D-1224). Nothing is saved; SpecImport keeps what it returns.
 *
 * @since 1.7.0
 */
final class SheetReader {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param PartSpecs $parts Which product each SKU names.
	 * @param Clock     $clock The time, which the import is stamped with.
	 */
	public function __construct( private PartSpecs $parts, private Clock $clock ) {}

	/**
	 * A file's text as an import that waits, or why it is not read.
	 *
	 * @since 1.7.0
	 *
	 * @param string $text      The file's text.
	 * @param string $key       The column rows are matched by: `id` or `sku`.
	 * @param string $separator The shop's decimal separator.
	 * @param int    $by        The user who sent it, who alone may confirm it.
	 * @return ImportState|list<string> The import, or the codes of why the file was not read.
	 */
	public function read( string $text, string $key, string $separator, int $by ): ImportState|array {
		if ( strlen( $text ) > SpecImport::MAX_BYTES ) {
			return array( SpecImport::FILE_BIG );
		}
		if ( 1 !== preg_match( '//u', $text ) ) {
			return array( SpecImport::FILE_NOT_UTF );
		}
		if ( str_starts_with( $text, "\xEF\xBB\xBF" ) ) {
			$text = substr( $text, 3 );
		}
		// The heading, the most rows a file may have, and one more to know it has too many.
		$rows   = Csv::parse( $text, Csv::delimiter( $text ), SpecImport::MAX_ROWS + 2 );
		$header = array_shift( $rows );
		if ( null === $header || array() === $rows ) {
			return array( SpecImport::FILE_EMPTY );
		}
		// Read to that limit, a file has too many rows when it has the one more.
		if ( SpecImport::MAX_ROWS + 1 === count( $rows ) ) {
			return array( SpecImport::ROWS_MANY );
		}
		$key      = SpecSheet::SKU === $key ? SpecSheet::SKU : SpecSheet::ID;
		$map      = SpecSheet::map( $header );
		$problems = array();
		if ( ! isset( $map['columns'][ $key ] ) ) {
			$problems[] = SpecImport::KEY_COLUMN;
		}
		if ( array() !== $map['twice'] ) {
			$problems[] = SpecImport::COLUMN_TWICE;
		}
		if ( array() === array_diff( array_keys( $map['columns'] ), array( SpecSheet::ID, SpecSheet::SKU, SpecSheet::NAME ) ) ) {
			$problems[] = SpecImport::NO_SPECS;
		}
		if ( array() !== $problems ) {
			return $problems;
		}
		// Which product each SKU names is asked once, here: a look-up a row on every draw of the page was 5,000
		// queries for the largest file. Whether the product still has that SKU is checked on each use.
		$found = array();
		if ( SpecSheet::SKU === $key ) {
			$skus = array();
			foreach ( $rows as $row ) {
				$skus[] = SpecRow::key( $row[ $map['columns'][ $key ] ] ?? '', $key );
			}
			$found = $this->parts->bySku( ...array_unique( array_filter( $skus, static fn( string $sku ): bool => '' !== $sku ) ) );
		}
		$now = $this->clock->now()->getTimestamp();
		return new ImportState( ImportState::WAITING, hash( 'sha256', $now . '|' . $text ), $key, $separator, $now, $map['columns'], $rows, count( $rows ), by: $by, found: $found );
	}
}
