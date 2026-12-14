<?php
/**
 * The tests' queue helpers find a job in the group the queue files it under.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\Upkeep;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.11.0 release audit's ALL-K2-1 and ALL-K2-30: the purge's benchmark asked for its re-run in the plugin's
 * group, where the queue never files an upkeep job, so its check could not fail. `IntegrationTestCase::queueGroup()`
 * is the helpers' one rule; each kind of job the queue files is found by `waiting()` and `pendingJobs()` after the
 * queue's own `enqueueDistinct()`.
 */
final class QueueGroupHelperTest extends IntegrationTestCase {

	public function test_every_kind_of_job_is_found_where_the_queue_files_it(): void {
		$queue = $this->service( Queue::class );
		foreach ( array( Options::JOB_REINDEX, GraphicLineKeys::JOB, GraphicLineKeys::OWED, ...Upkeep::jobs() ) as $hook ) {
			$queue->enqueueDistinct( $hook, array( 'from' => 7 ) );
			self::assertSame( array( array( 'from' => 7 ) ), self::waiting( $hook ), "{$hook} waits" );
			self::assertCount( 1, self::pendingJobs( $hook ), "{$hook} is pending" );
		}
	}
}
