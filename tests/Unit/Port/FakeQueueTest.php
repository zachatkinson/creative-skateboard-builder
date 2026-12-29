<?php
/**
 * The unit suite's queue.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Port;

use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's ALL-K2-18: cancelling a hook takes every action of it, as Action Scheduler's
 * `as_unschedule_all_actions()` does, the distinct ones too, and leaves another hook's.
 */
#[CoversNothing]
final class FakeQueueTest extends TestCase {

	public function test_cancelling_a_hook_takes_its_distinct_actions_queued_or_scheduled_and_no_other_hooks(): void {
		$queue = new FakeQueue();
		$queue->enqueueDistinct( 'cbuild_a', array( 'after' => 0 ) );
		$queue->enqueueDistinct( 'cbuild_a', array( 'after' => 5 ) );
		$queue->scheduleDistinct( 1800000000, 'cbuild_a', array( 'after' => 9 ) );
		$queue->enqueueDistinct( 'cbuild_b', array() );
		$queue->scheduleDistinct( 1800000000, 'cbuild_b', array() );

		$queue->cancelAll( 'cbuild_a' );

		self::assertSame( 0, $queue->pending( 'cbuild_a', 10 ) );
		self::assertSame( array( array( 'cbuild_b', array() ) ), $queue->distinct );
		self::assertSame( array( array( 'cbuild_b', array(), 1800000000 ) ), $queue->scheduledDistinct );
		self::assertSame( 1, $queue->pending( 'cbuild_b', 10 ) );
	}

	// TINT-26: the port's "pending or running", as `as_has_scheduled_action()` counts both.
	public function test_an_action_running_now_is_pending(): void {
		$queue = new FakeQueue();
		self::assertFalse( $queue->isPending( 'cbuild_a' ) );
		$queue->running['cbuild_a'] = true;
		self::assertTrue( $queue->isPending( 'cbuild_a' ) );
		self::assertFalse( $queue->isPending( 'cbuild_b' ) );
	}
}
