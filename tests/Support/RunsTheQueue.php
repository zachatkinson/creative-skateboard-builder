<?php
/**
 * The plugin's queue in a test: what waits, its groups emptied, its due actions run.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Install\QueueGroups;
use CreativeBranding\SkateboardBuilder\Port\Upkeep;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;

/**
 * For IntegrationTestCase: the queue's helpers, out of the base class (the 1.11.0 release audit's D-18, D-3581).
 */
trait RunsTheQueue {

	/**
	 * The arguments of the plugin's waiting actions with this hook.
	 *
	 * @param string $hook The action.
	 * @return list<array<mixed>>
	 */
	protected static function waiting( string $hook ): array {
		$actions = as_get_scheduled_actions(
			array(
				'hook'     => $hook,
				'group'    => self::queueGroup( $hook ),
				'status'   => \ActionScheduler_Store::STATUS_PENDING,
				'per_page' => -1,
				'orderby'  => 'action_id',
				'order'    => 'ASC',
			)
		);
		return array_values( array_map( static fn( \ActionScheduler_Action $action ): array => $action->get_args(), $actions ) );
	}

	/**
	 * WooCommerce's Action Scheduler tables are not among the core tables the suite reinstalls, so an action a test
	 * leaves behind would survive into the next run. Each of the plugin's groups is cleared, outside the transaction, so
	 * every test starts with an empty queue (Creative Search, reviews/M1.md): the upkeep jobs' group too, which was left
	 * (the 1.9.0 audit's ALL-H4-3, D-2437).
	 */
	protected static function clearQueues(): void {
		global $wpdb;
		if ( ! isset( $wpdb->actionscheduler_actions, $wpdb->actionscheduler_groups ) ) {
			return;
		}
		foreach ( QueueGroups::all() as $group ) {
			$wpdb->query( $wpdb->prepare( 'DELETE a FROM %i a INNER JOIN %i g ON g.group_id = a.group_id WHERE g.slug = %s', $wpdb->actionscheduler_actions, $wpdb->actionscheduler_groups, $group ) ); // phpcs:ignore
		}
	}

	/**
	 * Run the plugin's due actions as the queue's runner does, until none is due.
	 *
	 * @return int How many ran.
	 */
	protected static function work(): int {
		$ran = 0;
		do {
			$due = as_get_scheduled_actions(
				array(
					'group'        => Options::QUEUE_GROUP,
					'status'       => \ActionScheduler_Store::STATUS_PENDING,
					'date'         => as_get_datetime_object(),
					'date_compare' => '<=',
					'per_page'     => 50,
				),
				'ids'
			);
			foreach ( $due as $id ) {
				\ActionScheduler::runner()->process_action( (int) $id, 'tests' );
				++$ran;
			}
			self::assertLessThan( 200, $ran, 'the queue does not empty' );
		} while ( array() !== $due );
		return $ran;
	}

	/**
	 * Run the plugin's waiting actions, those due later too, as the queue's runner does once they are due.
	 *
	 * @return int How many ran.
	 */
	protected static function workAll(): int {
		$ran = 0;
		do {
			$waiting = as_get_scheduled_actions(
				array(
					'group'    => Options::QUEUE_GROUP,
					'status'   => \ActionScheduler_Store::STATUS_PENDING,
					'per_page' => 50,
				),
				'ids'
			);
			foreach ( $waiting as $id ) {
				\ActionScheduler::runner()->process_action( (int) $id, 'tests' );
				++$ran;
			}
			self::assertLessThan( 200, $ran, 'the queue does not empty' );
		} while ( array() !== $waiting );
		return $ran;
	}

	/**
	 * Pending actions of one hook in the group the queue files it under.
	 *
	 * @param string $hook Hook.
	 * @return int[]
	 */
	protected static function pendingJobs( string $hook ): array {
		return array_map(
			'intval',
			as_get_scheduled_actions(
				array(
					'hook'     => $hook,
					'group'    => self::queueGroup( $hook ),
					'status'   => \ActionScheduler_Store::STATUS_PENDING,
					'per_page' => 50,
				),
				'ids'
			)
		);
	}

	/**
	 * The group `ActionSchedulerQueue` files a hook under: the print file's jobs in theirs, the upkeep's in its own,
	 * every other in the plugin's. The helpers that ask for one hook read it from here, where each wrote the plugin's
	 * group and could not see an upkeep job (the 1.11.0 release audit's ALL-K2-1, ALL-K2-30);
	 * `QueueGroupHelperTest` holds it to the queue's own. `work()` and `workAll()` run the plugin's group alone, as a
	 * test that runs the upkeep or a print file asks for that job by its hook.
	 *
	 * @param string $hook The action.
	 */
	protected static function queueGroup( string $hook ): string {
		if ( in_array( $hook, array( GraphicLineKeys::JOB, GraphicLineKeys::OWED ), true ) ) {
			return GraphicLineKeys::PRINT_GROUP;
		}
		return in_array( $hook, Upkeep::jobs(), true ) ? Upkeep::GROUP : Options::QUEUE_GROUP;
	}
}
