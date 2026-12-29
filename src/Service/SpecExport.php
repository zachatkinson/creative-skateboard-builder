<?php
/**
 * Writes the specs sheet.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\PartLayers;
use CreativeBranding\SkateboardBuilder\Port\PartSpecs;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every product and variation with what it holds itself, read a page of `PAGE` at a time, so no query loads the whole
 * shop. The sheet itself is one string, `text()`, about a hundred bytes a part: some 200 kB at 2,000 parts, which the
 * screen's download and `wp cbuild specs export` write whole (the 1.9.0 audit's ALL-A2-7). What a part takes from a
 * chart or an attribute is not written: importing the sheet back must change nothing. Each cell goes through
 * `Csv::line()`, which keeps a spreadsheet from running it.
 *
 * @since 0.3.0
 */
final class SpecExport {

	/**
	 * Products in one page.
	 */
	public const int PAGE = 100;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @param PartSpecs  $parts  What each product holds.
	 * @param SpecTables $tables The charts, for their names.
	 */
	public function __construct( private PartSpecs $parts, private SpecTables $tables ) {}

	/**
	 * The parts' own layer images, for the `layer_image` column; without them it is written empty, as a 0.9.0
	 * container builds this class (D-208).
	 *
	 * @var PartLayers|null
	 */
	private ?PartLayers $layers = null;

	/**
	 * A copy with each part's own Layer image written by its file's name (Cowork's 1.0.0 request; D-287).
	 *
	 * @since 1.0.0
	 *
	 * @param PartLayers $layers The parts' own layer images.
	 */
	public function withLayers( PartLayers $layers ): self {
		$copy         = clone $this;
		$copy->layers = $layers;
		return $copy;
	}

	/**
	 * The packs' wheels, for the `pack_wheels` column, since 1.8.0; without them it is written empty, as an earlier
	 * release's container builds this class (D-208, D-1902).
	 *
	 * @var PackColumn|null
	 */
	private ?PackColumn $packs = null;

	/**
	 * A copy with each pack's wheels written by their SKUs (M18, L2-3, D-1902).
	 *
	 * @since 1.8.0
	 *
	 * @param WheelPacks $packs The packs.
	 */
	public function withPacks( WheelPacks $packs ): self {
		$copy        = clone $this;
		$copy->packs = new PackColumn( $packs, $this->parts );
		return $copy;
	}

	/**
	 * The heading row.
	 *
	 * @since 0.3.0
	 */
	public function header(): string {
		return Csv::line( SpecSheet::columns() );
	}

	/**
	 * One page of rows.
	 *
	 * @since 0.3.0
	 *
	 * @param int $page The page, from 1.
	 * @return string|null The rows, or null when the page before was the last.
	 */
	public function page( int $page ): ?string {
		$ids = $this->parts->page( $page, self::PAGE );
		if ( array() === $ids ) {
			return null;
		}
		$charts = $this->tables->all();
		$held   = $this->parts->read( ...$ids );
		$owned  = $this->layers?->owned( ...$ids ) ?? array();
		$packs  = $this->packs?->cells( ...$ids ) ?? array();
		$text   = '';
		foreach ( $ids as $id ) {
			$part = $held[ $id ] ?? null;
			if ( null === $part ) {
				continue;
			}
			$layer = null !== $this->layers && isset( $owned[ $id ] ) && $owned[ $id ]['own'] > 0 ? $this->layers->fileName( $owned[ $id ]['own'] ) : '';
			// Each cell by its column, then written in `columns()`' order, so the two can't fall out of step (SRV-35).
			$cells = array(
				SpecSheet::ID    => (string) $id,
				SpecSheet::SKU   => $part['sku'],
				SpecSheet::NAME  => $part['name'],
				SpecSheet::TABLE => $charts[ $part['table'] ]['name'] ?? '',
				SpecSheet::SIZE  => $part['size'],
				SpecSheet::LAYER => $layer,
				PackColumn::NAME => $packs[ $id ] ?? '',
			) + $part['fields'];
			$text .= Csv::line( array_map( static fn( string $column ): string => $cells[ $column ] ?? '', SpecSheet::columns() ) );
		}
		return $text;
	}

	/**
	 * The whole sheet.
	 *
	 * @since 0.3.0
	 */
	public function text(): string {
		$text = $this->header();
		$page = 1;
		$rows = $this->page( $page );
		while ( null !== $rows ) {
			$text .= $rows;
			$rows  = $this->page( ++$page );
		}
		return $text;
	}
}
