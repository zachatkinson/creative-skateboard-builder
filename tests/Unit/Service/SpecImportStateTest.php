<?php
/**
 * The specs import: the import in hand, who may confirm it, how long it waits and what is stored of it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Hooks\ImportExpiryJob;
use CreativeBranding\SkateboardBuilder\Port\ImportExpiry;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Service\SpecSheet;
use CreativeBranding\SkateboardBuilder\Tests\Support\SpecImportFixture;
use PHPUnit\Framework\TestCase;

/**
 * Spec, Admin, Import and export: a row per part, keyed on the product or variation ID, or on the SKU. An import first shows what it would change and any rows it can't read, and writes nothing until confirmed. The import waits at most an hour.
 */
final class SpecImportStateTest extends TestCase {

	use SpecImportFixture;

	public function test_a_new_file_takes_the_place_of_one_that_waits_and_each_has_its_own_token(): void {
		$this->import->read( "id,deck_width\n7,8\n" );
		$first = $this->import->state();
		$this->clock->advance( 1 );
		$this->import->read( "id,deck_width\n7,8\n" );
		$second = $this->import->state();
		self::assertNotNull( $first );
		self::assertNotNull( $second );
		self::assertNotSame( $first->token, $second->token );
		self::assertSame( 64, strlen( $second->token ) );
		$this->import->read( "id,deck_width\n7,9\n" );
		self::assertNotSame( $second->token, $this->import->state()?->token );

		self::assertFalse( $this->import->confirm( $first->token ) );
		self::assertSame( ImportState::WAITING, $this->import->state()?->status );
		self::assertSame( array(), $this->queue->calls );
	}

	public function test_only_who_sent_the_file_confirms_it_and_who_that_was_is_not_kept_after(): void {
		$this->import->read( "id,wheelbase\n7,14\n", 'id', '.', 5 );
		$state = $this->import->state();
		self::assertNotNull( $state );
		self::assertSame( 5, $state->by );
		self::assertSame( 5, $this->store->state['by'] ?? null );
		self::assertFalse( $this->import->confirm( $state->token, 6 ) );
		self::assertFalse( $this->import->confirm( $state->token ) );
		self::assertSame( array(), $this->queue->calls );
		self::assertTrue( $this->import->confirm( $state->token, 5 ) );
		self::assertSame( 0, $this->import->state()?->by );
		self::assertSame( 0, $this->store->state['by'] ?? null );
		self::assertSame( 0, ImportState::fromArray( array( 'status' => 'done', 'key' => 'id', 'by' => -1 ) )?->by );
		self::assertSame( 8, ImportState::fromArray( array( 'status' => 'waiting', 'key' => 'id', 'by' => 8 ) )?->by );
	}

	public function test_one_that_waits_is_forgotten_after_an_hour_or_when_discarded(): void {
		$this->import->read( "id,deck_width\n7,8\n" );
		$token = (string) $this->import->state()?->token;
		$this->clock->advance( SpecImport::KEEP );
		self::assertNotNull( $this->import->state() );
		$this->clock->advance( 1 );
		self::assertNull( $this->import->state() );
		self::assertNull( $this->store->state );
		self::assertFalse( $this->import->confirm( $token ) );

		$this->import->read( "id,deck_width\n7,8\n" );
		$this->import->discard();
		self::assertNull( $this->store->state );
		$this->import->discard();
		self::assertNull( $this->store->state );
	}

	public function test_a_waiting_imports_sender_is_forgotten_at_its_hour_with_nothing_reading_it(): void {
		self::assertSame( array(), $this->import->read( "id,deck_width\n7,8\n", SpecSheet::ID, '.', 5 ) );
		$this->clock->advance( 600 );
		self::assertSame( array(), $this->import->read( "id,deck_width\n7,9\n", SpecSheet::ID, '.', 5 ) );
		$read = $this->clock->now()->getTimestamp();
		self::assertSame( 5, $this->store->state['by'] ?? null );
		$this->clock->advance( SpecImport::KEEP + 1 );
		$this->runDue();
		self::assertNull( $this->store->state, "the sender's ID is still stored after the import's hour" );
		self::assertSame( $read + SpecImport::KEEP + 1, $this->queue->scheduled[ ImportExpiry::JOB ] ?? null, 'the clear is queued for the hour of the file read last' );
	}

	public function test_the_clear_leaves_an_import_that_is_confirmed_or_still_within_its_hour(): void {
		$this->import->read( "id,deck_width\n7,8\n" );
		$this->clock->advance( SpecImport::KEEP );
		( new ImportExpiryJob( fn(): SpecImport => $this->import ) )->run();
		self::assertNotNull( $this->store->state, 'within its hour' );
		self::assertTrue( $this->import->confirm( (string) $this->import->state()?->token ) );
		$this->clock->advance( SpecImport::KEEP + 1 );
		( new ImportExpiryJob( fn(): SpecImport => $this->import ) )->run();
		self::assertSame( ImportState::RUNNING, $this->import->state()?->status, 'a confirmed import runs on' );
	}

	/**
	 * Run each job the queue holds that is due, as Action Scheduler would.
	 */
	private function runDue(): void {
		$now = $this->clock->now()->getTimestamp();
		if ( isset( $this->queue->pending[ ImportExpiry::JOB ] ) && ( $this->queue->scheduled[ ImportExpiry::JOB ] ?? PHP_INT_MAX ) <= $now ) {
			unset( $this->queue->pending[ ImportExpiry::JOB ] );
			( new ImportExpiryJob( fn(): SpecImport => $this->import ) )->run();
		}
	}

	public function test_while_one_runs_no_file_is_read_and_it_is_not_discarded_or_confirmed_again(): void {
		$this->import->read( "id,deck_width\n7,8\n" );
		$token = (string) $this->import->state()?->token;
		self::assertTrue( $this->import->confirm( $token ) );
		$this->clock->advance( SpecImport::KEEP + 1 );

		self::assertSame( array( SpecImport::BUSY ), $this->import->read( "id,deck_width\n9,8\n" ) );
		$this->import->discard();
		self::assertSame( ImportState::RUNNING, $this->import->state()?->status );
		self::assertFalse( $this->import->confirm( $token ) );
		self::assertSame( array( SpecImport::JOB => 1 ), $this->queue->calls );

		$this->import->run();
		self::assertSame( ImportState::DONE, $this->import->state()?->status );
		self::assertSame( $this->clock->timestamp(), $this->import->state()?->at );
		$this->import->run();
		self::assertSame( array( 7 ), $this->parts->written );
		// One that has finished gives way to a new file, and can be put away.
		$this->import->discard();
		self::assertNull( $this->store->state );
	}

	public function test_the_job_does_nothing_with_no_import_or_one_not_confirmed(): void {
		$this->import->run();
		$this->import->read( "id,deck_width\n7,8\n" );
		$this->import->run();
		self::assertSame( array(), $this->parts->written );
		self::assertSame( ImportState::WAITING, $this->import->state()?->status );
	}

	public function test_what_is_stored_reads_back_and_anything_else_is_no_import(): void {
		$this->import->read( "id,wheelbase\n7,x\n" );
		$this->confirmAndRun();
		$state = $this->import->state();
		self::assertNotNull( $state );
		self::assertEquals( $state, ImportState::fromArray( $state->toArray() ) );
		self::assertSame( '.', $state->separator );

		self::assertNull( ImportState::fromArray( null ) );
		self::assertNull( ImportState::fromArray( array( 'status' => 'paused', 'key' => 'id' ) ) );
		self::assertNull( ImportState::fromArray( array( 'status' => 'waiting', 'key' => 'name' ) ) );
		$loose = ImportState::fromArray(
			array(
				'status'   => 'failed',
				'key'      => 'sku',
				'at'       => -5,
				'total'    => '9',
				'columns'  => array( 'sku' => 0, 3 => 4, 'id' => 'x' ),
				'rows'     => array( array( 'a' => 'A', 'b' => 2 ), 'x' ),
				'refused'  => array( 'x', array( 'row' => 3, 'part' => 'Katie deck' ) ),
				'failures' => 2,
				'cursor'   => 4,
				'changed'  => 5,
				'same'     => 6,
				'token'    => 7,
			)
		);
		self::assertNotNull( $loose );
		self::assertSame( 0, $loose->at );
		self::assertSame( 0, $loose->total );
		self::assertSame( array( 'sku' => 0 ), $loose->columns );
		self::assertSame( array( array( 'A', '' ), array() ), $loose->rows );
		self::assertSame(
			array(
				array(
					'row'  => 3,
					'part' => 'Katie deck',
					'key'  => '',
					'code' => '',
					'text' => '',
				),
			),
			$loose->refused
		);
		self::assertSame( array( 2, 4, 5, 6, '', '' ), array( $loose->failures, $loose->cursor, $loose->changed, $loose->same, $loose->token, $loose->separator ) );
		foreach ( array( 'waiting', 'running', 'done' ) as $status ) {
			self::assertSame( $status, ImportState::fromArray( array( 'status' => $status, 'key' => 'id' ) )?->status );
		}
	}
}
