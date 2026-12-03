<?php
/**
 * The plugin's background work, as it stands.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\FailedWork;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Service\ImportState;
use CreativeBranding\SkateboardBuilder\Service\ReindexState;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryImportStore;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryReindexStore;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-52 (D-1235): Site Health and the Catalogue check read the background work through one
 * reader.
 */
#[CoversClass( FailedWork::class )]
final class FailedWorkTest extends TestCase {

	public function test_the_work_is_read_once_its_failed_jobs_counted_from_the_last_finished_reindex(): void {
		$reindex          = new InMemoryReindexStore();
		$queue            = new FakeQueue();
		$imports          = new InMemoryImportStore();
		$queue->failures  = 3;
		$reindex->state   = ( new ReindexState( ReindexState::DONE, 40, 37, 1, 2 ) )->toArray();
		$imports->state   = ( new ImportState( ImportState::FAILED, 't', 'id', '.', 1, array(), array(), 1 ) )->toArray();
		$work             = ( new FailedWork( $reindex, $queue, $imports ) )->read();
		self::assertSame( ReindexState::DONE, $work['reindex']?->phase );
		self::assertSame( ImportState::FAILED, $work['import']?->status );
		self::assertSame( 3, $work['failed'] );
		self::assertSame( 2, $queue->since, 'from when the reindex finished' );

		$reindex->state = null;
		$imports->state = null;
		$none           = ( new FailedWork( $reindex, $queue, $imports ) )->read();
		self::assertNull( $none['reindex'] );
		self::assertNull( $none['import'] );
		self::assertSame( 0, $queue->since, 'from the beginning with no reindex' );
	}

	public function test_the_previous_releases_call_says_the_same(): void {
		$done = new ReindexState( ReindexState::DONE, 3, 300, 100, 200 );
		self::assertSame( FailedWork::since( $done ), Health::since( $done ) );
		self::assertSame( 200, FailedWork::since( $done ) );
		self::assertSame( 0, FailedWork::since( new ReindexState( ReindexState::DONE, 3, 300, 100 ) ), 'done, with no time it finished: from the beginning' );
	}
}
