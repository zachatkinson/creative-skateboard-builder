<?php
/**
 * Plugin Name: Creative Skateboard Builder e2e held queue
 * Description: Test fixture, mapped as a must-use plugin by .wp-env.json: while the option `e2e_hold_queue_for_cbuild` is set, no web request runs Action Scheduler's queue, by WP-Cron or by its async request, so a test can check a job's running state before the job runs. WP-CLI's `action-scheduler run` still runs it, as `finish()` in import.spec.ts does (the 1.10.0 audit's ALL-M-7, D-3280). Never shipped.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

// phpcs:ignoreFile -- a test fixture outside the plugin.

/**
 * Whether the queue is held, read when asked, not when the request started: a WP-Cron request spawned before a test
 * set the option ran Action Scheduler's queue after it, as the option was not there when that request read the
 * options, and ran the import the test held (run 50559252266, import.spec.ts, "Check again" not found: the page
 * already showed the import done). The request's caches of the options are dropped first, so a later write is seen.
 */
function cbuild_e2e_queue_held(): bool {
	wp_cache_delete( 'alloptions', 'options' );
	wp_cache_delete( 'notoptions', 'options' );
	wp_cache_delete( 'e2e_hold_queue_for_cbuild', 'options' );
	return (bool) get_option( 'e2e_hold_queue_for_cbuild' );
}

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) ) {
	// No new batch starts, by WP-Cron or by the async request, and none is dispatched.
	add_filter(
		'action_scheduler_queue_runner_concurrent_batches',
		static fn( $batches ) => cbuild_e2e_queue_held() ? 0 : $batches
	);
	add_filter(
		'action_scheduler_allow_async_request_runner',
		static fn( $allow ) => cbuild_e2e_queue_held() ? false : $allow
	);
	// A runner already going stops after the action in hand, before it claims another batch.
	add_filter(
		'action_scheduler_maximum_execution_time_likely_to_be_exceeded',
		static fn( $exceeded ) => $exceeded || cbuild_e2e_queue_held()
	);
}
