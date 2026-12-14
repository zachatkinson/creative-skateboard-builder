<?php
/**
 * Each test starts with the plugin's queue groups empty.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Install\QueueGroups;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\Upkeep;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * The 1.9.0 audit's ALL-H4-3 (D-2437): the upkeep group's actions survived from one test into the next. A test's own
 * transaction is rolled back, but anything committed, as a table's DDL commits, outlives it. The first test leaves an
 * action in each group, committed; the second, run after it, finds none.
 */
final class QueueClearingTest extends IntegrationTestCase {

	public function test_a_test_leaves_an_action_in_each_group(): void {
		as_enqueue_async_action( Options::JOB_MIGRATE, array(), Options::QUEUE_GROUP );
		$later = $this->service( Clock::class )->now()->getTimestamp() + DAY_IN_SECONDS;
		foreach ( QueueGroups::all() as $group ) {
			as_schedule_single_action( $later, Upkeep::jobs()[0], array(), $group );
		}
		global $wpdb;
		$wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- as a DDL statement's implicit commit does.
		// Each group the next test finds empty holds an action here, or its emptiness proves nothing (ALL-L3-1).
		foreach ( QueueGroups::all() as $group ) {
			self::assertNotSame( array(), as_get_scheduled_actions( array( 'group' => $group, 'status' => '', 'per_page' => 5 ), 'ids' ), "{$group} holds an action" );
		}
	}

	/**
	 * @depends test_a_test_leaves_an_action_in_each_group
	 */
	public function test_the_next_test_starts_with_every_group_empty(): void {
		foreach ( QueueGroups::all() as $group ) {
			self::assertSame( array(), as_get_scheduled_actions( array( 'group' => $group, 'status' => '', 'per_page' => 5 ), 'ids' ), "{$group} is left empty" );
		}
	}
}
