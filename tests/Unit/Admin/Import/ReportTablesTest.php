<?php
/**
 * The import in hand, counted, and its changes and the rows that cannot be read drawn as the screen's two tables.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Import;

use CreativeBranding\SkateboardBuilder\Admin\Import\Cells;
use CreativeBranding\SkateboardBuilder\Admin\Import\ImportReport;
use CreativeBranding\SkateboardBuilder\Admin\Import\LabelOrder;
use CreativeBranding\SkateboardBuilder\Admin\Import\ReportTables;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\LayerNeeds;
use CreativeBranding\SkateboardBuilder\Service\PackColumn;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecIndexer;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;
use CreativeBranding\SkateboardBuilder\Service\SpecWriter;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryImportStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryPartSpecs;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecIndex;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecSource;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemorySpecTables;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018, D-2140): the import screen's counts, its changes cell by cell in the reader's words, and the two
 * tables the screen draws of them. The screen's request is ImportScreenTest's, in wp-env.
 */
#[CoversClass( ImportReport::class )]
#[CoversClass( ReportTables::class )]
#[CoversClass( Cells::class )]
final class ReportTablesTest extends TestCase {

	private SpecImport $import;

	protected function setUp(): void {
		$parts        = new InMemoryPartSpecs();
		$tables       = new InMemorySpecTables();
		$this->import = new SpecImport( $parts, $tables, new SpecWriter( $tables ), new InMemoryImportStore(), new FakeQueue(), new FakeClock(), new FakeLogger(), new LayerNeeds( new SpecIndexer( new InMemorySpecIndex(), new InMemoryShopSettings(), new FakeClock(), new InMemorySpecSource( array() ) ), new InMemoryKits() ) );
		$parts->add( 7, 'DK-7750', array( 'deck_width' => '7.7500' ), 0, '', 'Katie 7.75' );
		$parts->add( 9, 'TR-149', array(), 0, '', 'Stage 11' );
		$parts->add( 8, 'TR-8', array( 'wheelbase' => '14.0000' ), 0, '', '' );
	}

	public function test_a_waiting_import_counts_its_rows_and_says_each_change_in_the_readers_words(): void {
		self::assertSame( array(), $this->import->read( "id,wheelbase,deck_width\n7,14 1/4,8.25\n9,,\n5,,\n8,,\n" ) );
		$report = ImportReport::of( $this->import->state(), $this->import );
		self::assertSame(
			array(
				'rows'    => 4,
				'done'    => 0,
				'changed' => 2,
				'same'    => 1,
				'refused' => 1,
			),
			$report->counts
		);
		self::assertSame(
			array(
				array(
					'row'    => 2,
					'part'   => 'Katie 7.75',
					'column' => 'Deck width',
					'from'   => '7.75 in',
					'to'     => '8.25 in',
				),
				array(
					'row'    => 2,
					'part'   => 'Katie 7.75',
					'column' => 'Wheelbase',
					'from'   => 'Nothing',
					'to'     => '14.25 in',
				),
				array(
					'row'    => 5,
					'part'   => 'TR-8',
					'column' => 'Wheelbase',
					'from'   => '14 in',
					'to'     => 'Nothing',
				),
			),
			$report->changes
		);
		self::assertSame( array( 4 ), array_column( $report->wrong, 'row' ) );
	}

	public function test_an_import_that_no_longer_waits_says_its_own_counts_and_counts_a_row_refused_twice_once(): void {
		$refused = array(
			array(
				'row'  => 3,
				'part' => 'Katie 7.75',
				'key'  => 'sku',
				'code' => SpecImport::SKU_MISMATCH,
				'text' => 'VEN-56',
			),
			array(
				'row'  => 3,
				'part' => 'Katie 7.75',
				'key'  => 'deck_width',
				'code' => SpecImport::SKU_MISMATCH,
				'text' => 'x',
			),
			array(
				'row'  => 6,
				'part' => 'Stage 11',
				'key'  => 'id',
				'code' => SpecImport::SKU_MISMATCH,
				'text' => '9',
			),
		);
		$state   = new ImportState( ImportState::RUNNING, 't', 'id', '.', 1, array(), array(), 10, 12, 4, 3, $refused );
		$report  = ImportReport::of( $state, $this->import );
		self::assertSame(
			array(
				'rows'    => 10,
				'done'    => 10,
				'changed' => 4,
				'same'    => 3,
				'refused' => 2,
			),
			$report->counts,
			'no more done than there are rows'
		);
		self::assertSame( array(), $report->changes, 'only a waiting import is planned again' );
		self::assertSame( $refused, $report->wrong );
		self::assertSame( 4, ImportReport::of( new ImportState( ImportState::RUNNING, 't', 'id', '.', 1, array(), array(), 10, 4 ), $this->import )->counts['done'] );
	}

	public function test_no_import_counts_nothing(): void {
		$report = ImportReport::of( null, $this->import );
		self::assertSame(
			array(
				'rows'    => 0,
				'done'    => 0,
				'changed' => 0,
				'same'    => 0,
				'refused' => 0,
			),
			$report->counts
		);
		self::assertSame( array(), $report->changes );
		self::assertSame( array(), $report->wrong );
	}

	public function test_a_column_is_named_and_a_cell_shown_as_the_reader_reads_them(): void {
		self::assertSame( 'ID', Cells::column( SpecSheet::ID ) );
		self::assertSame( 'SKU', Cells::column( SpecSheet::SKU ) );
		self::assertSame( 'Maker\'s chart', Cells::column( SpecSheet::TABLE ) );
		self::assertSame( 'Size in the chart', Cells::column( SpecSheet::SIZE ) );
		self::assertSame( 'Layer image', Cells::column( SpecSheet::LAYER ) );
		self::assertSame( 'Wheels in this pack', Cells::column( PackColumn::NAME ) );
		self::assertSame( 'Deck width', Cells::column( 'deck_width' ) );
		self::assertSame( 'colour', Cells::column( 'colour' ), 'a column that names no spec, as it is' );
		self::assertSame( 'Nothing', Cells::shown( 'deck_width', '' ) );
		self::assertSame( '8.25 in', Cells::shown( 'deck_width', '8.2500' ) );
		self::assertSame( 'Red', Cells::shown( 'colour', 'Red' ) );
	}

	public function test_the_changes_are_a_table_by_row_and_spec_with_the_specs_found_in_their_order(): void {
		$this->import->read( "id,wheelbase,deck_width\n7,14 1/4,7.75\n8,14,8\n" );
		$changes = ReportTables::of( ImportReport::of( $this->import->state(), $this->import ) )['changes']->toArray();
		self::assertSame( 'cbuild-changes', $changes['id'] );
		self::assertSame( 'What would change', $changes['label'] );
		self::assertSame( array( 'Row', 'Part', 'Spec', 'Now', 'After' ), array_column( $changes['columns'], 'label' ) );
		self::assertSame( array( 'row', 'part', 'spec', 'from', 'to' ), array_column( $changes['columns'], 'id' ) );
		self::assertSame( 'integer', $changes['columns'][0]['type'] );
		self::assertTrue( $changes['columns'][1]['search'] );
		self::assertSame(
			array(
				array(
					'value' => 'Deck width',
					'label' => 'Deck width',
				),
				array(
					'value' => 'Wheelbase',
					'label' => 'Wheelbase',
				),
			),
			$changes['columns'][2]['elements']
		);
		self::assertSame(
			array(
				'id'   => '1',
				'row'  => '3',
				'part' => 'TR-8',
				'spec' => 'Deck width',
				'from' => 'Nothing',
				'to'   => '8 in',
			),
			$changes['rows'][1]
		);
		self::assertSame( array( '0', '1' ), array_column( $changes['rows'], 'id' ) );
		self::assertSame( 'Wheelbase', $changes['rows'][0]['spec'], 'the specs found in the rows\' order, the filter\'s in their names\'' );
		self::assertSame( array( 'title' => 'part' ), $changes['titled'] );
		self::assertSame(
			array(
				'title'       => 'part',
				'description' => 'spec',
				'columns'     => array( 'from', 'to' ),
			),
			$changes['narrow']
		);
		self::assertSame( 'Search by part', $changes['search'] );
		self::assertSame( 50, $changes['perPage'] );
		self::assertSame( 'No change matches.', $changes['empty'] );
	}

	public function test_a_spec_two_rows_change_is_in_the_filter_once(): void {
		$this->import->read( "id,deck_width\n7,8\n8,8.5\n" );
		$changes = ReportTables::of( ImportReport::of( $this->import->state(), $this->import ) )['changes']->toArray();
		self::assertCount( 2, $changes['rows'] );
		self::assertSame( array( 'Deck width' ), array_column( $changes['columns'][2]['elements'], 'value' ) );
	}

	// The 1.11.0 audit's ALL-A-12 (D-3319): the filter's specs are in the reader's alphabet, an accented label among the
	// others, not after Z as bytes would put it.
	public function test_the_filters_specs_are_in_the_readers_alphabetical_order(): void {
		$GLOBALS['cbuild_test_translations'] = array(
			'Deck width' => 'Largeur du plateau',
			'Wheelbase'  => 'Écartement',
		);
		try {
			$this->import->read( "id,wheelbase,deck_width\n7,14 1/4,7.75\n8,14,8\n" );
			$changes = ReportTables::of( ImportReport::of( $this->import->state(), $this->import ) )['changes']->toArray();
			self::assertSame( array( 'Écartement', 'Largeur du plateau' ), array_column( $changes['columns'][2]['elements'], 'value' ) );
		} finally {
			unset( $GLOBALS['cbuild_test_translations'] );
		}
		self::assertSame( array( 'apple', 'Écart', 'zone' ), LabelOrder::sorted( array( 'zone', 'Écart', 'apple' ) ), 'the locale\'s collator' );
		self::assertSame( array( 'apple', 'Écart', 'zone' ), LabelOrder::by( null, array( 'zone', 'Écart', 'apple' ) ), 'without the intl extension, by the letters without their accents' );
		self::assertSame( array(), LabelOrder::by( null, array() ) );
	}

	public function test_the_rows_that_cannot_be_read_are_a_table_by_row_and_column_in_the_columns_order(): void {
		$state = new ImportState(
			ImportState::DONE,
			't',
			'id',
			'.',
			1,
			array(),
			array(),
			4,
			4,
			refused: array(
				array(
					'row'  => 3,
					'part' => 'Katie 7.75',
					'key'  => 'sku',
					'code' => SpecImport::SKU_MISMATCH,
					'text' => 'VEN-56',
				),
				array(
					'row'  => 4,
					'part' => '',
					'key'  => 'id',
					'code' => SpecImport::PART_MISSING,
					'text' => '5',
				),
			)
		);
		$wrong = ReportTables::of( ImportReport::of( $state, $this->import ) )['wrong']->toArray();
		self::assertSame( 'cbuild-wrong', $wrong['id'] );
		self::assertSame( 'Rows that cannot be read', $wrong['label'] );
		self::assertSame( array( 'Row', 'Part', 'Column', 'What is wrong' ), array_column( $wrong['columns'], 'label' ) );
		self::assertSame( array( 'row', 'part', 'column', 'problem' ), array_column( $wrong['columns'], 'id' ) );
		self::assertSame( 'integer', $wrong['columns'][0]['type'] );
		self::assertSame( array( 'ID', 'SKU' ), array_column( $wrong['columns'][2]['elements'], 'value' ) );
		self::assertSame(
			array(
				'id'      => '1',
				'row'     => '4',
				'part'    => '',
				'column'  => 'ID',
				'problem' => 'No product is "5".',
			),
			$wrong['rows'][1]
		);
		self::assertSame( '0', $wrong['rows'][0]['id'] );
		self::assertSame( array( 'title' => 'part' ), $wrong['titled'] );
		self::assertSame(
			array(
				'problem' => array(
					'minWidth' => '16rem',
					'maxWidth' => '24rem',
				),
			),
			$wrong['sized']
		);
		self::assertSame(
			array(
				'title'       => 'part',
				'description' => 'problem',
				'columns'     => array( 'column' ),
			),
			$wrong['narrow']
		);
		self::assertSame( 50, $wrong['perPage'] );
		self::assertSame( 'No row matches.', $wrong['empty'] );
	}
}
