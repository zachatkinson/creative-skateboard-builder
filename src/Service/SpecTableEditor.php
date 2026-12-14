<?php
/**
 * Adds, saves and deletes the makers' charts.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\SpecTables;
use RuntimeException;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A chart is saved whole or not at all: a row half right would give some trucks their figures and leave the rest
 * with last year's. Each figure is read as the index reads it and stored as the index writes it, so a chart typed
 * with a comma or a fraction reads the same in every locale.
 *
 * @since 0.3.0
 */
final class SpecTableEditor {

	/**
	 * The longest name a chart takes, and the most rows.
	 */
	public const int MAX_NAME = 190;
	public const int MAX_ROWS = 100;

	/**
	 * The fields of a row that are not spec keys, and of the table.
	 */
	public const string NAME   = 'name';
	public const string SIZE   = 'size';
	public const string SOURCE = 'source';
	public const string READ   = 'read_on';

	/**
	 * What can be wrong. A figure's problem carries the domain's own code.
	 */
	public const string NAME_MISSING   = 'name_missing';
	public const string NAME_LONG      = 'name_long';
	public const string NAME_TAKEN     = 'name_taken';
	public const string TABLE_MISSING  = StoredSpecs::TABLE_MISSING;
	public const string SIZE_MISSING   = StoredSpecs::SIZE_MISSING;
	public const string SIZE_LONG      = 'size_long';
	public const string SIZE_DUPLICATE = 'size_duplicate';
	public const string SOURCE_LONG    = 'source_long';
	public const string DATE_INVALID   = 'date_invalid';
	public const string TOO_MANY       = 'rows_too_many';
	public const string RANGE          = SpecWriter::RANGE;

	/**
	 * Constructor.
	 *
	 * @since 0.3.0
	 *
	 * @since 1.9.0 Takes the log, where the container gives it (D-2378).
	 *
	 * @param SpecTables  $tables The charts.
	 * @param Logger|null $log    Says why WordPress refused to save a chart.
	 */
	public function __construct( private SpecTables $tables, private ?Logger $log = null ) {}

	/**
	 * Add a chart with no rows yet.
	 *
	 * @since 0.3.0
	 *
	 * @param string $name The maker's name.
	 */
	public function add( string $name ): TableDraft {
		$problem = $this->nameRefused( trim( $name ) );
		if ( null !== $problem ) {
			return new TableDraft( 0, array( $problem ) );
		}
		try {
			return new TableDraft( $this->tables->create( trim( $name ), SpecTable::read( array() ) ), array() );
		} catch ( RuntimeException $refused ) {
			return $this->notSaved( 0, $refused );
		}
	}

	/**
	 * Save a chart's name and rows, all or none.
	 *
	 * @since 0.3.0
	 *
	 * @param int          $id        The chart's ID.
	 * @param string       $name      The maker's name.
	 * @param array<mixed> $rows      The rows as typed, each with `size`, `source`, `read_on` and `specs`, a figure
	 *                                per spec key. A row with nothing in it is no row.
	 * @param string       $separator The shop's decimal separator.
	 */
	public function save( int $id, string $name, array $rows, string $separator = '.' ): TableDraft {
		if ( ! isset( $this->tables->all()[ $id ] ) ) {
			return new TableDraft( $id, array( self::problem( 0, self::NAME, self::TABLE_MISSING ) ) );
		}
		$typed    = TypedChart::read( $rows, $separator );
		$problem  = $this->nameRefused( trim( $name ), $id );
		$problems = null === $problem ? $typed->problems : array( $problem, ...$typed->problems );
		if ( array() === $problems ) {
			try {
				$this->tables->update( $id, trim( $name ), SpecTable::read( $typed->rows ) );
			} catch ( RuntimeException $refused ) {
				return $this->notSaved( $id, $refused );
			}
		}
		return new TableDraft( $id, $problems );
	}

	/**
	 * Delete a chart for good. Parts that name it keep the name, and the Catalogue check lists them.
	 *
	 * @since 0.3.0
	 *
	 * @param int $id The chart's ID.
	 * @return bool Whether there was one to delete.
	 */
	public function delete( int $id ): bool {
		if ( ! isset( $this->tables->all()[ $id ] ) ) {
			return false;
		}
		$this->tables->delete( $id );
		return true;
	}

	/**
	 * Why a name cannot be a chart's, or null when it can.
	 *
	 * @param string $name The name, trimmed.
	 * @param int    $id   The chart the name is for, 0 for a new one.
	 * @return array{row: int, field: string, code: string}|null
	 */
	private function nameRefused( string $name, ?int $id = null ): ?array {
		if ( '' === $name ) {
			return self::problem( 0, self::NAME, self::NAME_MISSING );
		}
		if ( strlen( $name ) > self::MAX_NAME ) {
			return self::problem( 0, self::NAME, self::NAME_LONG );
		}
		foreach ( $this->tables->all() as $other => $chart ) {
			// Whatever its case: an import names a chart as a person typed it into a sheet.
			if ( $other !== $id && ChartNames::same( $chart['name'], $name ) ) {
				return self::problem( 0, self::NAME, self::NAME_TAKEN );
			}
		}
		return null;
	}

	/**
	 * The draft of a chart WordPress refused to save, as a plugin's filter can, with why in the log (D-2378). The
	 * rows stay as typed on the screen, as with any other problem.
	 *
	 * @param int              $id      The chart's ID, 0 for a new one.
	 * @param RuntimeException $refused Why: the charts' `PluginException`.
	 */
	private function notSaved( int $id, RuntimeException $refused ): TableDraft {
		$this->log?->log( Logger::ERROR, $refused->getMessage() );
		return new TableDraft( $id, array( self::problem( 0, self::NAME, ChartNotSaved::CODE ) ) );
	}

	/**
	 * A problem.
	 *
	 * @param int    $row   The row, from 1; 0 for the table.
	 * @param string $field The field.
	 * @param string $code  The code.
	 * @return array{row: int, field: string, code: string}
	 */
	private static function problem( int $row, string $field, string $code ): array {
		return array(
			'row'   => $row,
			'field' => $field,
			'code'  => $code,
		);
	}
}
