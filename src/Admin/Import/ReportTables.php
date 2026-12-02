<?php
/**
 * The Import tab's report, as the admin kit's tables.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Import;

use CreativeBranding\SkateboardBuilder\Admin\Form\Table;
use CreativeBranding\SkateboardBuilder\Admin\Sentences;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes what a waiting import would change, and the rows it cannot read, as the kit's tables: each carries every
 * row the page has, up to its limit, pages them and says how many more there are (D-631, D-1189).
 *
 * @since 1.7.0 From 0.3.0 to 1.6.0, `ImportScreen::changesTable()` and `wrongTable()`.
 */
final class ReportTables {

	/**
	 * The report's two tables.
	 *
	 * @since 1.7.0
	 *
	 * @param ImportReport $report The report.
	 * @return array{changes: Table, wrong: Table}
	 */
	public static function of( ImportReport $report ): array {
		return array(
			'changes' => self::footnoted( self::changes( $report->changes ) ),
			'wrong'   => self::footnoted( self::wrong( $report->wrong ) ),
		);
	}

	/**
	 * A table that holds fewer rows than it has, with how many more.
	 *
	 * @param Table $table The table.
	 */
	private static function footnoted( Table $table ): Table {
		if ( $table->beyond() <= 0 ) {
			return $table;
		}
		/* translators: %s: how many more rows a list has than it shows. */
		return $table->footnote( sprintf( _n( 'And %s more.', 'And %s more.', $table->beyond(), 'creative-skateboard-builder' ), number_format_i18n( $table->beyond() ) ) );
	}

	/**
	 * What a waiting import would change, as the kit's table: filtered by spec and searched by part (D-631).
	 *
	 * @param list<array{row: int, part: string, column: string, from: string, to: string}> $changes The changes.
	 */
	private static function changes( array $changes ): Table {
		$specs = array_values( array_unique( array_column( $changes, 'column' ) ) );
		sort( $specs );
		$rows = array();
		foreach ( $changes as $at => $change ) {
			$rows[] = array(
				'id'   => (string) $at,
				'row'  => (string) $change['row'],
				'part' => $change['part'],
				'spec' => $change['column'],
				'from' => $change['from'],
				'to'   => $change['to'],
			);
		}
		return Table::of(
			'cbuild-changes',
			__( 'What would change', 'creative-skateboard-builder' ),
			array(
				'row'  => __( 'Row', 'creative-skateboard-builder' ),
				'part' => __( 'Part', 'creative-skateboard-builder' ),
				'spec' => __( 'Spec', 'creative-skateboard-builder' ),
				'from' => __( 'Now', 'creative-skateboard-builder' ),
				'to'   => __( 'After', 'creative-skateboard-builder' ),
			)
		)
			->numbered( 'row' )
			// The part as the title at every width, as core's tables have one (D-1000).
			->titled( 'part' )
			// A phone shows the part, the spec under it, and Now and After (D-792).
			->narrow( 'part', 'spec', array( 'from', 'to' ) )
			->searched( array( 'part' ), __( 'Search by part', 'creative-skateboard-builder' ) )
			->filtered( 'spec', array_combine( $specs, $specs ) )
			->paged( 50 )
			->empty( __( 'No change matches.', 'creative-skateboard-builder' ) )
			->listed( $rows );
	}

	/**
	 * The rows that cannot be read, as the kit's table: filtered by column (D-631).
	 *
	 * @param list<array{row: int, part: string, key: string, code: string, text: string}> $wrong The problems.
	 */
	private static function wrong( array $wrong ): Table {
		$rows    = array();
		$columns = array();
		foreach ( $wrong as $at => $entry ) {
			$column             = Cells::column( $entry['key'] );
			$columns[ $column ] = $column;
			$rows[]             = array(
				'id'      => (string) $at,
				'row'     => (string) $entry['row'],
				'part'    => $entry['part'],
				'column'  => $column,
				'problem' => Sentences::rowProblem( $entry['code'], $entry['text'] ),
			);
		}
		ksort( $columns );
		return Table::of(
			'cbuild-wrong',
			__( 'Rows that cannot be read', 'creative-skateboard-builder' ),
			array(
				'row'     => __( 'Row', 'creative-skateboard-builder' ),
				'part'    => __( 'Part', 'creative-skateboard-builder' ),
				'column'  => __( 'Column', 'creative-skateboard-builder' ),
				'problem' => __( 'What is wrong', 'creative-skateboard-builder' ),
			)
		)
			->numbered( 'row' )
			->titled( 'part' )
			->sized( 'problem', '16rem', '24rem' )
			// A phone shows the part, what is wrong under it, and the column (D-792).
			->narrow( 'part', 'problem', array( 'column' ) )
			->filtered( 'column', $columns )
			->paged( 50 )
			->empty( __( 'No row matches.', 'creative-skateboard-builder' ) )
			->listed( $rows );
	}
}
