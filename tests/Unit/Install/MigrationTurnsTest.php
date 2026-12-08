<?php
/**
 * When a request queues the migrations, runs them itself, or is the queued job, and what follows a finished run.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Install;

use CreativeBranding\SkateboardBuilder\Install\Migrations\Cursor;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRegistry;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationRunner;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationState;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationStatus;
use CreativeBranding\SkateboardBuilder\Install\Migrations\MigrationTurns;
use CreativeBranding\SkateboardBuilder\Port\Reindex;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\CountingMigration;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeLogger;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryMigrationStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\ThrowingMigration;
use PHPUnit\Framework\TestCase;

/**
 * The rules Hooks\InstallHooks held, where Infection reaches them (the 1.9.0 audit's ALL-H4-1, D-2324).
 */
final class MigrationTurnsTest extends TestCase {

	private InMemoryMigrationStore $store;
	private FakeQueue $queue;
	private FakeClock $clock;
	private CountingMigration $migration;
	private int $built = 0;
	private int $reindexed = 0;

	protected function setUp(): void {
		$this->store     = new InMemoryMigrationStore();
		$this->queue     = new FakeQueue();
		$this->clock     = new FakeClock();
		$this->migration = new CountingMigration();
		$this->built     = 0;
		$this->reindexed = 0;
	}

	private function runner( ?\CreativeBranding\SkateboardBuilder\Install\Migrations\Migration $migration = null ): MigrationRunner {
		++$this->built;
		return new MigrationRunner( new MigrationRegistry( $migration ?? $this->migration ), $this->store, $this->clock, new FakeLogger(), $this->queue );
	}

	private function turns( bool $withStore = true, ?\CreativeBranding\SkateboardBuilder\Install\Migrations\Migration $migration = null ): MigrationTurns {
		$reindex = new class( $this->reindexed ) implements Reindex {
			public function __construct( private int &$count ) {}

			public function requestReindex(): void {
				++$this->count;
			}

			public function requestRenditions(): int {
				return 0;
			}
		};
		return new MigrationTurns( fn(): MigrationRunner => $this->runner( $migration ), static fn(): Reindex => $reindex, $withStore ? $this->store : null );
	}

	public function test_a_request_that_may_not_run_them_queues_the_job_when_the_schema_is_behind(): void {
		$this->turns()->onRequest( false );
		self::assertSame( 1, $this->queue->calls[ Options::JOB_MIGRATE ] ?? 0, 'queued once' );
		self::assertSame( 0, $this->migration->runs, 'not run here' );
	}

	public function test_a_request_that_may_run_them_queues_nothing(): void {
		$this->turns()->onRequest( true );
		self::assertSame( array(), $this->queue->calls );
		self::assertSame( 0, $this->built, 'no runner built' );
	}

	public function test_a_current_schema_queues_nothing_and_builds_no_runner(): void {
		$this->store->version = MigrationRegistry::VERSION;
		$this->turns()->onRequest( false );
		$this->turns()->onAdmin( true );
		self::assertSame( array(), $this->queue->calls );
		self::assertSame( 0, $this->built, 'the store answers alone' );
		self::assertSame( 0, $this->migration->runs );
	}

	public function test_without_a_store_the_runner_answers(): void {
		$this->store->version = MigrationRegistry::VERSION;
		$this->turns( false )->onRequest( false );
		self::assertSame( 1, $this->built, 'the runner read the version' );
		self::assertSame( array(), $this->queue->calls );
		$this->store->version = '0';
		$turns = $this->turns( false );
		$turns->onRequest( false );
		$turns->onRequest( false );
		self::assertTrue( $this->queue->isPending( Options::JOB_MIGRATE ) );
		self::assertSame( 2, $this->built, 'one runner a request, built at the first ask' );
	}

	public function test_a_failed_migration_still_waiting_queues_nothing(): void {
		$this->store->seed( ( new MigrationState( 'counting_1', MigrationStatus::Pending, Cursor::start() ) )->started( 1 )->failed( 'full', $this->clock->timestamp() + 600 ) );
		$this->turns()->onRequest( false );
		self::assertSame( array(), $this->queue->calls );
	}

	public function test_an_admin_request_that_may_runs_them_and_every_part_is_read_again(): void {
		$this->turns()->onAdmin( true );
		self::assertSame( 1, $this->migration->runs );
		self::assertSame( 1, $this->reindexed );
	}

	public function test_an_admin_request_that_may_not_runs_nothing(): void {
		$this->turns()->onAdmin( false );
		self::assertSame( 0, $this->migration->runs );
		self::assertSame( 0, $this->built );
		self::assertSame( 0, $this->reindexed );
	}

	public function test_the_job_runs_them_and_every_part_is_read_again(): void {
		$this->turns()->job();
		self::assertSame( 1, $this->migration->runs );
		self::assertSame( 1, $this->reindexed );
	}

	public function test_a_job_that_fails_schedules_its_retry_as_the_job_itself_and_reads_nothing_again(): void {
		$this->turns( true, new ThrowingMigration() )->job();
		self::assertSame( 1, $this->queue->plainScheduled[ Options::JOB_MIGRATE ] ?? 0, 'from inside the job, not dropped as a duplicate of itself' );
		self::assertSame( 0, $this->reindexed );
	}

	public function test_an_admin_run_that_fails_schedules_its_retry_once(): void {
		$this->turns( true, new ThrowingMigration() )->onAdmin( true );
		self::assertSame( 0, $this->queue->plainScheduled[ Options::JOB_MIGRATE ] ?? 0 );
		self::assertArrayHasKey( Options::JOB_MIGRATE, $this->queue->scheduled );
		self::assertSame( 0, $this->reindexed );
	}
}
