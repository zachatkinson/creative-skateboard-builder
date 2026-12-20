<?php
/**
 * The specs import: a confirmed import run in batches, and a batch that fails.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Port\ImportExpiry;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\SpecImport;
use CreativeBranding\SkateboardBuilder\Tests\Support\SpecImportFixture;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Spec, Admin, Import and export: a row per part, keyed on the product or variation ID, or on the SKU. An import first shows what it would change and any rows it can't read, and writes nothing until confirmed.
 */
final class SpecImportRunTest extends TestCase {

	use SpecImportFixture;

	/**
	 * A file of this many rows read and confirmed, each giving a wheelbase of 14 to a part of its own, 101 on.
	 *
	 * @param int $rows How many rows.
	 */
	private function confirmedRows( int $rows ): void {
		$text = "id,wheelbase\n";
		for ( $id = 1; $id <= $rows; $id++ ) {
			$this->parts->add( 100 + $id );
			$text .= ( 100 + $id ) . ",14\n";
		}
		$this->import->read( $text );
		$this->import->confirm( (string) $this->import->state()?->token );
	}

	public function test_a_long_file_runs_a_batch_at_a_time_from_where_it_got_to(): void {
		$text = "id,wheelbase\n";
		for ( $id = 1; $id <= SpecImport::BATCH + 2; $id++ ) {
			$this->parts->add( 100 + $id, 'S' . $id );
			$text .= ( 100 + $id ) . ",14\n";
		}
		$this->import->read( $text );
		$started = $this->clock->timestamp();
		self::assertTrue( $this->import->confirm( (string) $this->import->state()?->token ) );
		$this->clock->advance( 5 );

		$this->import->run();
		$state = $this->import->state();
		self::assertNotNull( $state );
		self::assertSame( ImportState::RUNNING, $state->status );
		self::assertSame( SpecImport::BATCH, $state->cursor );
		self::assertSame( SpecImport::BATCH, $state->changed );
		self::assertSame( $started, $state->at );
		self::assertCount( SpecImport::BATCH + 2, $state->rows );
		self::assertSame( array( SpecImport::JOB => 1 ), $this->queue->plain );
		self::assertSame( 100 + SpecImport::BATCH, end( $this->parts->written ) );

		$this->import->run();
		$state = $this->import->state();
		self::assertNotNull( $state );
		self::assertSame( ImportState::DONE, $state->status );
		self::assertSame( SpecImport::BATCH + 2, $state->changed );
		self::assertSame( $started + 5, $state->at );
		self::assertSame( array( SpecImport::JOB => 1 ), $this->queue->plain );
		self::assertCount( SpecImport::BATCH + 2, $this->parts->written );
	}

	public function test_a_file_of_exactly_one_batch_is_done_in_one_and_refusals_add_up_across_batches(): void {
		$this->confirmedRows( SpecImport::BATCH );
		$this->import->run();
		self::assertSame( ImportState::DONE, $this->import->state()?->status );
		self::assertSame( array(), $this->queue->plain );

		$this->import->read( "id,wheelbase\n404,1\n" . str_repeat( "7,14\n", SpecImport::BATCH ) . "405,1\n" );
		$after = $this->confirmAndRun();
		self::assertSame( array( 2, SpecImport::BATCH + 3 ), array_values( array_unique( array_column( array_filter( $after->refused, static fn( array $problem ): bool => 'part_missing' === $problem['code'] ), 'row' ) ) ) );
		self::assertCount( SpecImport::BATCH + 2, $after->refused );
	}

	// Claude in Cowork's review of milestone 3, minor 3: a queue runner could take the command's queued batches and
	// run them beside it, doubling an import's counts and its refused rows.
	public function test_an_import_run_now_writes_every_batch_and_queues_nothing(): void {
		$rows = '';
		for ( $part = 100; $part < 350; $part++ ) {
			$this->parts->add( $part, 'P-' . $part, array(), 0, '', 'Part ' . $part );
			$rows .= $part . ",8.25\n";
		}
		self::assertSame( array(), $this->import->read( "id,deck_width\n" . $rows . "999999,8\n" ) );
		$token = $this->import->state()?->token ?? '';

		self::assertNull( $this->import->runNow( 'not the token' ), 'not the import that was shown' );
		$state = $this->import->runNow( $token );
		self::assertSame( ImportState::DONE, $state?->status );
		self::assertSame( array( 250, 0, 1 ), array( $state->changed, $state->same, count( $state->refused ) ) );
		self::assertSame( array(), $this->queue->plain );
		self::assertSame( array(), $this->queue->calls );
		self::assertFalse( $this->queue->isPending( SpecImport::JOB ) );
	}

	public function test_an_import_run_now_stops_at_a_batch_that_fails_and_leaves_its_retry_to_the_queue(): void {
		self::assertSame( array(), $this->import->read( "id,deck_width\n7,8.5\n" ) );
		$this->parts->fails   = new RuntimeException( 'The database went away.' );
		$this->parts->failsOn = 7;
		$state                = $this->import->runNow( $this->import->state()?->token ?? '' );
		self::assertSame( array( ImportState::RUNNING, 1 ), array( $state?->status, $state?->failures ) );
		self::assertSame( 1, $this->queue->plainScheduled[ SpecImport::JOB ] );
		self::assertSame( array(), $this->queue->plain );
	}

	public function test_a_batch_that_fails_is_logged_and_tried_again_then_the_import_stops(): void {
		$this->import->read( "id,wheelbase\n7,14\n9,14\n" );
		$this->import->confirm( (string) $this->import->state()?->token );
		$this->parts->fails   = new RuntimeException( 'The database went away.' );
		$this->parts->failsOn = 9;
		$now                  = $this->clock->timestamp();

		$this->import->run();
		$state = $this->import->state();
		self::assertNotNull( $state );
		self::assertSame( ImportState::RUNNING, $state->status );
		self::assertSame( 1, $state->failures );
		self::assertSame( 0, $state->cursor );
		self::assertSame( 0, $state->changed );
		self::assertCount( 2, $state->rows );
		self::assertSame( array( ImportExpiry::JOB => $now + SpecImport::KEEP + 1, SpecImport::JOB => $now + SpecImport::RETRY_AFTER ), $this->queue->scheduled, 'the retry, beside the read file\'s clear' );
		self::assertSame( array( SpecImport::JOB => array() ), $this->queue->scheduledWith );
		self::assertSame(
			array(
				'level'   => 'error',
				'message' => 'A batch of the specs import failed.',
				'context' => array(
					'row'      => 2,
					'failures' => 1,
					'error'    => 'The database went away.',
				),
			),
			$this->logger->lines[0]
		);

		$this->import->run();
		self::assertSame( $now + SpecImport::RETRY_AFTER * 2, $this->queue->scheduled[ SpecImport::JOB ] );
		$this->import->run();
		self::assertSame( $now + SpecImport::RETRY_AFTER * 4, $this->queue->scheduled[ SpecImport::JOB ] );
		$this->clock->advance( 9 );
		$this->import->run();
		$state = $this->import->state();
		self::assertNotNull( $state );
		self::assertSame( ImportState::FAILED, $state->status );
		self::assertSame( ImportState::MAX_FAILURES, $state->failures );
		self::assertSame( array(), $state->rows );
		self::assertSame( $now + 9, $state->at );
		self::assertSame( array( SpecImport::JOB => 3 ), $this->queue->plainScheduled );
		self::assertCount( 4, $this->logger->lines );

		// The part written before the failure was written once, and a batch that failed counts nothing; a retry that
		// works counts it as the same (the next case). The counts are asserted, not only the write (ALL-K5-28).
		self::assertSame( array( 7 ), $this->parts->written );
		self::assertSame( array( 0, 0, 0 ), array( $state->changed, $state->same, count( $state->refused ) ) );
	}

	public function test_a_batch_that_works_after_one_that_failed_goes_on_and_clears_the_count(): void {
		$this->confirmedRows( SpecImport::BATCH + 1 );
		$this->parts->fails   = new RuntimeException( 'Once.' );
		$this->parts->failsOn = 150;
		$this->import->run();
		$this->parts->fails = null;
		$this->import->run();
		$state = $this->import->state();
		self::assertNotNull( $state );
		self::assertSame( 0, $state->failures );
		self::assertSame( SpecImport::BATCH, $state->cursor );
		self::assertSame( SpecImport::BATCH - 49, $state->changed );
		self::assertSame( 49, $state->same );
	}
}
