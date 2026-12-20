<?php
/**
 * The specs import: a file read into a plan, matched by ID or SKU, and the rows refused.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecTable;
use CreativeBranding\SkateboardBuilder\Service\Csv;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\SpecExport;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\SpecImportFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin, Import and export: a row per part, keyed on the product or variation ID, or on the SKU. An import first shows what it would change and any rows it can't read, and writes nothing until confirmed.
 */
final class SpecImportReadTest extends TestCase {

	use SpecImportFixture;

	public function test_the_job_has_the_name_the_plugin_lists(): void {
		self::assertSame( Options::JOB_IMPORT, SpecImport::JOB );
		self::assertContains( SpecImport::JOB, Options::jobs() );
		self::assertContains( Options::IMPORT, Options::names() );
	}

	public function test_reading_a_file_writes_nothing_and_shows_what_it_would_change(): void {
		self::assertSame( array(), $this->import->read( "id,deck_width,wheelbase\n7,8.25,14 1/4\n9,,\n" ) );

		self::assertSame( array(), $this->parts->written );
		self::assertSame( array(), $this->queue->calls );
		$state = $this->import->state();
		self::assertNotNull( $state );
		self::assertSame( ImportState::WAITING, $state->status );
		self::assertSame( 2, $state->total );
		self::assertSame( $this->clock->timestamp(), $state->at );
		self::assertSame( array( 0, 0, 0, 0, array() ), array( $state->cursor, $state->changed, $state->same, $state->failures, $state->refused ) );
		self::assertSame( array( 0, 0, 0, 0, 0 ), array( $this->store->state['cursor'] ?? null, $this->store->state['changed'] ?? null, $this->store->state['same'] ?? null, $this->store->state['failures'] ?? null, $this->store->state['by'] ?? null ) );
		self::assertSame( hash( 'sha256', $this->clock->timestamp() . "|id,deck_width,wheelbase\n7,8.25,14 1/4\n9,,\n" ), $state->token );

		$plan = $this->plan();
		self::assertSame( array( array( 7, 9 ) ), $this->parts->reads );
		self::assertSame( array( 2, 3 ), array_column( $plan, 'row' ) );
		self::assertSame( array( 7, 9 ), array_column( $plan, 'part' ) );
		self::assertSame( 'Katie 7.75', $plan[0]['name'] );
		self::assertSame( 'DK-7750', $plan[0]['sku'] );
		self::assertSame(
			array(
				array(
					'key'  => 'deck_width',
					'from' => '7.7500',
					'to'   => '8.2500',
				),
				array(
					'key'  => 'wheelbase',
					'from' => '',
					'to'   => '14.2500',
				),
			),
			$plan[0]['changes']
		);
		self::assertSame( array(), $plan[0]['problems'] );
		self::assertSame( array(), $plan[1]['changes'] );
		self::assertSame( array(), $plan[1]['problems'] );
	}

	public function test_confirmed_it_writes_each_part_that_changes_in_the_background(): void {
		$this->import->read( "id,deck_width\n7,8.25\n9,\n" );
		$after = $this->confirmAndRun();

		self::assertSame( array( 7 ), $this->parts->written );
		self::assertSame( array( 'deck_width' => '8.2500' ), $this->parts->held[7]['fields'] );
		self::assertSame( ImportState::DONE, $after->status );
		self::assertSame( 1, $after->changed );
		self::assertSame( 1, $after->same );
		self::assertSame( array(), $after->refused );
		self::assertSame( array(), $after->rows );
		self::assertSame( 2, $after->total );
		self::assertSame( array( SpecImport::JOB => 1 ), $this->queue->calls );
	}

	public function test_a_column_left_out_is_left_and_a_blank_cell_is_removed(): void {
		$this->parts->add( 7, 'DK-7750', array( 'deck_width' => '7.7500', 'wheelbase' => '14.0000', 'later_key' => 'x' ), $this->chart, '149' );
		$this->import->read( "id,deck_width\n7,\n" );
		$this->confirmAndRun();
		self::assertSame( array( 'wheelbase' => '14.0000', 'later_key' => 'x' ), $this->parts->held[7]['fields'] );
		self::assertSame( $this->chart, $this->parts->held[7]['table'] );
		self::assertSame( '149', $this->parts->held[7]['size'] );
	}

	public function test_a_short_row_reads_its_missing_cells_as_blank(): void {
		$this->import->read( "id,wheelbase,deck_width\n7\n" );
		$plan = $this->plan();
		self::assertSame( array( 'deck_width' ), array_column( $plan[0]['changes'], 'key' ) );
		self::assertSame( '', $plan[0]['changes'][0]['to'] );
	}

	public function test_rows_are_matched_by_sku_when_asked(): void {
		$this->import->read( "sku;id;deck_width\nDK-7750;9;8,25\nNOPE;7;8\n", 'sku', ',' );
		$plan = $this->plan();
		self::assertSame( array( array( 7 ) ), $this->parts->reads );
		self::assertSame( 7, $plan[0]['part'] );
		self::assertSame( array(), $plan[0]['problems'] );
		self::assertSame( '8.2500', $plan[0]['changes'][0]['to'] );
		self::assertSame( array( 'sku:part_missing' ), self::codes( $plan[1] ) );
		self::assertSame( 'NOPE', $plan[1]['problems'][0]['text'] );
		self::assertSame( 0, $plan[1]['part'] );
	}

	// Issue #25: a batch read every product the file names, not its own rows'.
	public function test_a_batch_matched_by_sku_reads_the_products_of_its_own_rows_alone(): void {
		$this->import->read( "sku,deck_width\nDK-7750,8\nTR-149,8\n", 'sku' );
		$state = $this->import->state();
		self::assertNotNull( $state );
		$this->parts->reads = array();
		$first              = $this->import->plan( $state, 0, 1 );
		$second             = $this->import->plan( $state, 1, 1 );
		self::assertSame( array( array( 7 ), array( 9 ) ), $this->parts->reads );
		self::assertSame( array( 7, 9 ), array( $first[0]['part'], $second[0]['part'] ) );
	}

	public function test_which_product_a_sku_names_is_asked_once_and_checked_on_each_use(): void {
		$this->import->read( "sku,deck_width\nDK-7750,8\n,8\nDK-7750,9\nNOPE,8\nTR-149,8\n", 'sku' );
		self::assertSame( array( array( 'DK-7750', 'NOPE', 'TR-149' ) ), $this->parts->asked, 'each SKU once, and no blank one' );
		self::assertSame( array( 'DK-7750' => 7, 'TR-149' => 9 ), $this->store->state['found'] ?? null );
		$this->plan();
		$this->plan();
		self::assertCount( 1, $this->parts->asked, 'a draw of the page asks nothing more' );
		// The found products are kept while the import runs, and dropped at its end.
		$token = (string) $this->import->state()?->token;
		$this->import->confirm( $token );
		self::assertSame( array( 'DK-7750' => 7, 'TR-149' => 9 ), $this->store->state['found'] ?? null );
		// A product that lost its SKU since is not the row's any more.
		$this->parts->held[9]['sku'] = 'TR-159';
		$this->import->run();
		$state = $this->import->state();
		self::assertSame( ImportState::DONE, $state?->status );
		self::assertSame( array(), $state?->found );
		self::assertSame( array( 2, 3, 4, 5, 6 ), array_column( (array) $state?->refused, 'row' ) );
		self::assertSame( array( 'key_twice', 'key_missing', 'key_twice', 'part_missing', 'part_missing' ), array_column( (array) $state?->refused, 'code' ) );
		self::assertSame( array(), $this->parts->written );
		self::assertCount( 1, $this->parts->asked );
	}

	public function test_the_products_found_by_sku_are_kept_through_a_retry_and_dropped_when_the_import_stops(): void {
		$state = new ImportState( ImportState::RUNNING, 't', 'sku', '.', 1, array( 'sku' => 0 ), array( array( 'A' ) ), 1, found: array( 'A' => 7 ) );
		for ( $failure = 1; $failure < ImportState::MAX_FAILURES; $failure++ ) {
			$state = $state->failed( 5 );
			self::assertSame( array( 'A' => 7 ), $state->found, (string) $failure );
			self::assertSame( array( 'A' => 7 ), ImportState::fromArray( $state->toArray() )?->found );
		}
		self::assertSame( array(), $state->failed( 5 )->found );
		self::assertSame( array(), ImportState::fromArray( array( 'status' => 'running', 'key' => 'sku', 'found' => array( 'A' => 0, 'B' => '7', 'C' => -1 ) ) )?->found, 'only a product ID is one' );
		self::assertSame( array( '12' => 7 ), ImportState::fromArray( array( 'status' => 'running', 'key' => 'sku', 'found' => array( 12 => 7 ) ) )?->found, 'a SKU that is all digits' );
	}

	public function test_matched_by_id_no_sku_is_asked_for_and_none_is_kept(): void {
		$this->import->read( "id,sku,deck_width\n7,DK-7750,8\n" );
		self::assertSame( array(), $this->parts->asked );
		self::assertSame( array(), $this->store->state['found'] ?? null );
	}

	public function test_a_running_import_with_no_job_is_given_one_and_only_then(): void {
		self::assertFalse( $this->import->resume(), 'none in hand' );
		$this->import->read( "id,deck_width\n7,8\n" );
		self::assertFalse( $this->import->resume(), 'one that waits has no job to lose' );
		$this->import->confirm( (string) $this->import->state()?->token );
		self::assertFalse( $this->import->resume(), 'its job waits' );
		self::assertSame( array( SpecImport::JOB => 1 ), $this->queue->calls );

		// The queue was emptied under it, as a deactivation does.
		$this->queue->cancelAll( SpecImport::JOB );
		self::assertTrue( $this->import->resume() );
		self::assertTrue( $this->queue->isPending( SpecImport::JOB ) );
		self::assertSame( array( SpecImport::JOB => 2 ), $this->queue->calls );

		// A new file finds it stopped, starts it again, and still waits for it.
		$this->queue->cancelAll( SpecImport::JOB );
		self::assertSame( array( SpecImport::BUSY ), $this->import->read( "id,deck_width\n9,8\n" ) );
		self::assertTrue( $this->queue->isPending( SpecImport::JOB ) );
		$this->import->run();
		self::assertSame( ImportState::DONE, $this->import->state()?->status );
		self::assertFalse( $this->import->resume(), 'one that is done' );
	}

	public function test_a_file_with_too_many_rows_is_refused_without_reading_all_of_it(): void {
		// Counted, not timed (the 1.11.0 release audit's ALL-K5-17): the reader asks for the heading, the most rows and one
		// more, and the parse stops there however long the file, so 1.6 MB of short rows is never read whole.
		$text = "id,deck_width\n" . str_repeat( "7,8\n", 400000 );
		self::assertSame( array( SpecImport::ROWS_MANY ), $this->import->read( $text ) );
		self::assertCount( SpecImport::MAX_ROWS + 2, Csv::parse( $text, ',', SpecImport::MAX_ROWS + 2 ), 'the rows read' );
		self::assertSame( array( SpecImport::ROWS_MANY ), $this->import->read( "id,deck_width\n" . str_repeat( "7,8\n", SpecImport::MAX_ROWS + 1 ) ) );
		self::assertNull( $this->store->state );
	}

	public function test_matched_by_id_a_sku_that_is_another_parts_refuses_the_row(): void {
		$this->import->read( "id,sku,deck_width\n7,TR-149,8\n9,TR-149,8\n7,,8\n" );
		$this->parts->add( 11, '' );
		$state = $this->import->state();
		self::assertNotNull( $state );
		$plan = $this->import->plan( $state, 0, 2 );
		self::assertCount( 2, $plan );
		// Row 2 is also in the file twice, and both are said.
		self::assertSame( array( 'id:key_twice', 'sku:sku_mismatch' ), self::codes( $plan[0] ) );
		self::assertSame( array(), self::codes( $plan[1] ) );

		$this->parts->add( 7, 'DK-7750', array( 'deck_width' => '7.7500' ), $this->chart, '149', 'Katie 7.75' );
		$this->import->read( "id,sku,deck_width\n7,TR-149,8\n" );
		$plan = $this->plan();
		self::assertSame( array( 'sku:sku_mismatch' ), self::codes( $plan[0] ) );
		self::assertSame( 'TR-149', $plan[0]['problems'][0]['text'] );
		self::assertSame( array(), $plan[0]['changes'] );
		// A row that is refused still says which part it was for, and what the part holds.
		self::assertSame( array( 'Katie 7.75', 'DK-7750', array( 'deck_width' => '7.7500' ), $this->chart, '149' ), array( $plan[0]['name'], $plan[0]['sku'], $plan[0]['fields'], $plan[0]['table'], $plan[0]['size'] ) );

		// A blank SKU cell is no claim, and nor is the SKU of a part that is not there.
		$this->import->read( "id,sku,deck_width\n7,,8\n404,X,8\n9,TR-149,8\n" );
		$this->parts->reads = array();
		$state              = $this->import->state();
		self::assertNotNull( $state );
		$plan = $this->import->plan( $state, 1, 2 );
		self::assertSame( array( array( 404, 9 ) ), $this->parts->reads );
		self::assertSame( array( 3, 4 ), array_column( $plan, 'row' ) );
		self::assertSame( array( 'id:part_missing' ), self::codes( $plan[0] ) );
		self::assertSame( array( 404, '', '', array(), 0, '' ), array( $plan[0]['part'], $plan[0]['name'], $plan[0]['sku'], $plan[0]['fields'], $plan[0]['table'], $plan[0]['size'] ) );
		self::assertSame( array(), self::codes( $plan[1] ) );
		self::assertSame( array(), self::codes( $this->import->plan( $state, 0, 1 )[0] ) );
	}

	public function test_a_row_with_no_key_a_key_twice_or_no_such_part_is_refused(): void {
		$this->import->read( "id,deck_width\n,8\nseven,8\n-7,8\n0,8\n7,8\n07,8\n404,8\n9,8\n" );
		$plan = $this->plan();
		self::assertSame(
			array(
				array( 'id:key_missing' ),
				array( 'id:key_missing' ),
				array( 'id:key_missing' ),
				array( 'id:key_missing' ),
				array( 'id:key_twice' ),
				array( 'id:key_twice' ),
				array( 'id:part_missing' ),
				array(),
			),
			array_map( self::codes( ... ), $plan )
		);
		self::assertSame( array( array( 7, 404, 9 ) ), $this->parts->reads );
		self::assertSame( 'seven', $plan[1]['problems'][0]['text'] );
		self::assertSame( '7', $plan[5]['problems'][0]['text'] );
		self::assertSame( '404', $plan[6]['problems'][0]['text'] );
		// Rows with no key are not each other's duplicates.
		$after = $this->confirmAndRun();
		self::assertSame( array( 9 ), $this->parts->written );
		self::assertSame( 1, $after->changed );
		self::assertSame( 0, $after->same );
		self::assertCount( 7, $after->refused );
		self::assertSame(
			array(
				'row'  => 2,
				'part' => '',
				'key'  => 'id',
				'code' => 'key_missing',
				'text' => '',
			),
			$after->refused[0]
		);
	}

	public function test_a_row_with_a_cell_that_is_wrong_is_not_written_at_all(): void {
		$this->import->read( "id,deck_width,wheelbase\n7,wide,14\n" );
		$plan = $this->plan();
		self::assertSame( array( 'deck_width:measure_malformed' ), self::codes( $plan[0] ) );
		self::assertSame( 'wide', $plan[0]['problems'][0]['text'] );
		$after = $this->confirmAndRun();
		self::assertSame( array(), $this->parts->written );
		self::assertSame( array( 'deck_width' => '7.7500' ), $this->parts->held[7]['fields'] );
		self::assertSame( 0, $after->changed );
		self::assertSame( 'deck_width', $after->refused[0]['key'] );
	}

	public function test_a_chart_is_named_by_its_name_and_a_size_must_be_in_it(): void {
		$this->import->read( "id,spec_table,spec_size\n9,Independent,149\n7,Independent,999\n" );
		$plan = $this->plan();
		self::assertSame(
			array(
				array(
					'key'  => 'spec_table',
					'from' => '',
					'to'   => 'Independent',
				),
				array(
					'key'  => 'spec_size',
					'from' => '',
					'to'   => '149',
				),
			),
			$plan[0]['changes']
		);
		self::assertSame( array( 'spec_table:size_missing' ), self::codes( $plan[1] ) );
		$this->confirmAndRun();
		self::assertSame( $this->chart, $this->parts->held[9]['table'] );
		self::assertSame( '149', $this->parts->held[9]['size'] );
		self::assertSame( 0, $this->parts->held[7]['table'] );
	}

	// The 1.9.0 audit's ALL-A2-4: a chart's name is unique whatever its case (SpecTableEditor), and a sheet typed by
	// hand names it as a person writes it, but the import matched its case exactly and refused "independent".
	public function test_a_chart_is_named_whatever_its_case(): void {
		$this->tables->create( 'Indépendant', SpecTable::read( array( array( 'size' => '149' ) ) ) );
		$this->import->read( "id,spec_table,spec_size\n9,independent,149\n7,INDÉPENDANT,149\n" );
		$plan = $this->plan();
		self::assertSame( array(), $plan[0]['problems'], 'independent is Independent' );
		self::assertSame( array(), $plan[1]['problems'], 'INDÉPENDANT is Indépendant, with mbstring' );
		$this->confirmAndRun();
		self::assertSame( $this->chart, $this->parts->held[9]['table'] );
	}

	public function test_a_chart_no_shop_has_or_two_share_is_refused_and_a_blank_one_is_removed(): void {
		$this->tables->create( 'Thunder', SpecTable::read( array() ) );
		$this->tables->create( 'Thunder', SpecTable::read( array() ) );
		$this->parts->add( 9, 'TR-149', array(), $this->chart, '149' );
		$this->import->read( "id,spec_table\n7,Venture\n9,Thunder\n" );
		$plan = $this->plan();
		self::assertSame( array( 'spec_table:table_unknown' ), self::codes( $plan[0] ) );
		self::assertSame( 'Venture', $plan[0]['problems'][0]['text'] );
		self::assertSame( array( 'spec_table:table_ambiguous' ), self::codes( $plan[1] ) );

		// The chart removed, the size kept: the size column is not in the file.
		$this->import->read( "id,spec_table\n9,\n" );
		$plan = $this->plan();
		self::assertSame(
			array(
				array(
					'key'  => 'spec_table',
					'from' => 'Independent',
					'to'   => '',
				),
			),
			$plan[0]['changes']
		);
		self::assertSame( 0, $plan[0]['table'] );
		self::assertSame( '149', $plan[0]['size'] );

		// The size alone, against the chart the part names now.
		$this->import->read( "id,spec_size\n9,\n" );
		$plan = $this->plan();
		self::assertSame( array( 'spec_size' ), array_column( $plan[0]['changes'], 'key' ) );
		self::assertSame( $this->chart, $plan[0]['table'] );
		$this->import->read( "id,spec_size\n9,151\n" );
		self::assertSame( array( 'spec_table:size_missing' ), self::codes( $this->plan()[0] ) );
	}

	public function test_an_export_read_back_changes_nothing(): void {
		$this->parts->add( 9, 'TR-149', array( 'height_class' => 'mid' ), $this->chart, '149', '=Stage' );
		$this->import->read( "\xEF\xBB\xBF" . ( new SpecExport( $this->parts, $this->tables ) )->text() );
		foreach ( $this->plan() as $row ) {
			self::assertSame( array(), $row['problems'] );
			self::assertSame( array(), $row['changes'] );
		}
		$after = $this->confirmAndRun();
		self::assertSame( 2, $after->same );
		self::assertSame( array(), $this->parts->written );
	}

	/**
	 * @return iterable<string, array{string, list<string>}>
	 */
	public static function refusedFiles(): iterable {
		yield 'nothing' => array( '', array( SpecImport::FILE_EMPTY ) );
		yield 'a heading alone' => array( "id,deck_width\n", array( SpecImport::FILE_EMPTY ) );
		yield 'not UTF-8' => array( "id,deck_width\n7,\xC3\x28\n", array( SpecImport::FILE_NOT_UTF ) );
		yield 'no key column' => array( "sku,deck_width\nA,8\n", array( SpecImport::KEY_COLUMN ) );
		yield 'a column twice' => array( "id,deck_width,deck_width\n7,8,9\n", array( SpecImport::COLUMN_TWICE ) );
		yield 'nothing to import' => array( "id,sku,name,notes\n7,A,B,C\n", array( SpecImport::NO_SPECS ) );
		yield 'all three' => array( "sku,sku,name\nA,A,B\n", array( SpecImport::KEY_COLUMN, SpecImport::COLUMN_TWICE, SpecImport::NO_SPECS ) );
		yield 'too many rows' => array( "id,deck_width\n" . str_repeat( "7,8\n", SpecImport::MAX_ROWS + 1 ), array( SpecImport::ROWS_MANY ) );
		yield 'too big' => array( "id,deck_width\n7,8\n" . str_repeat( ' ', SpecImport::MAX_BYTES ), array( SpecImport::FILE_BIG ) );
	}

	public function test_a_plans_rows_are_sorted_once_and_a_row_with_a_problem_is_refused_whole(): void {
		$row  = static fn( int $at, array $changes, array $problems, string $name = '', string $sku = '' ): array => array(
			'row'      => $at,
			'part'     => $at * 10,
			'name'     => $name,
			'sku'      => $sku,
			'fields'   => array(),
			'table'    => 0,
			'size'     => '',
			'changes'  => $changes,
			'problems' => $problems,
		);
		$to   = array(
			'key'  => 'width',
			'from' => '8',
			'to'   => '8.25',
		);
		$bad  = static fn( string $key ): array => array(
			'key'  => $key,
			'code' => 'not_a_number',
			'text' => 'x',
		);
		$plan = array( $row( 2, array( $to ), array() ), $row( 3, array(), array() ), $row( 4, array( $to ), array( $bad( 'width' ), $bad( 'length' ) ) ), $row( 5, array(), array() ) );

		$summary = SpecImport::summary( $plan );

		self::assertSame( array( $plan[0] ), $summary['changed'] );
		self::assertSame( 2, $summary['same'] );
		self::assertSame(
			array(
				array(
					'row'  => 4,
					'part' => '',
				) + $bad( 'width' ),
				array(
					'row'  => 4,
					'part' => '',
				) + $bad( 'length' ),
			),
			$summary['refused']
		);
		// A row that cannot be read names its part, as the shop names it or else by its SKU (the M15 walkthrough's #16).
		self::assertSame(
			array( 'Katie deck', 'DK-2' ),
			array_column(
				SpecImport::summary( array( $row( 6, array(), array( $bad( 'width' ) ), 'Katie deck', 'DK-1' ), $row( 7, array(), array( $bad( 'width' ) ), '', 'DK-2' ) ) )['refused'],
				'part'
			)
		);
		self::assertSame( 1, $summary['rows'] );
		self::assertSame(
			array(
				'changed' => array(),
				'same'    => 0,
				'refused' => array(),
				'rows'    => 0,
			),
			SpecImport::summary( array() )
		);
	}

	#[\PHPUnit\Framework\Attributes\DataProvider( 'refusedFiles' )]
	public function test_a_file_that_cannot_be_read_is_refused_whole( string $text, array $problems ): void {
		self::assertSame( $problems, $this->import->read( $text ) );
		self::assertNull( $this->store->state );
	}

	public function test_the_most_rows_and_the_most_bytes_are_read(): void {
		self::assertSame( array(), $this->import->read( "id,deck_width\n" . str_repeat( "7,8\n", SpecImport::MAX_ROWS ) ) );
		$text = "id,deck_width\n7,8\n";
		self::assertSame( array(), $this->import->read( $text . str_repeat( ' ', SpecImport::MAX_BYTES - strlen( $text ) ) ) );
		self::assertSame( 1, $this->import->state()?->total );
	}

	public function test_a_key_other_than_sku_is_the_id_and_headings_match_in_any_case(): void {
		self::assertSame( array(), $this->import->read( "ID,Deck_Width\n7,8\n", 'name' ) );
		self::assertSame( 'id', $this->import->state()?->key );
		self::assertSame( array( 'id' => 0, 'deck_width' => 1 ), $this->import->state()?->columns );
	}
}
