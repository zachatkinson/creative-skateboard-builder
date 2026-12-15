<?php
/**
 * Plugin Name: Creative Skateboard Builder e2e held queue
 * Description: Test fixture, mapped as a must-use plugin by .wp-env.json: while the option `e2e_hold_queue_for_cbuild` is set, no web request runs Action Scheduler's queue, by WP-Cron or by its async request, so a test can check a job's running state before the job runs. WP-CLI's `action-scheduler run` still runs it, as `finish()` in import.spec.ts does (the 1.10.0 audit's ALL-M-7, D-3280). Never shipped.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

// phpcs:ignoreFile -- a test fixture outside the plugin.

if ( ! ( defined( 'WP_CLI' ) && WP_CLI ) && get_option( 'e2e_hold_queue_for_cbuild' ) ) {
	add_filter( 'action_scheduler_queue_runner_concurrent_batches', '__return_zero' );
	add_filter( 'action_scheduler_allow_async_request_runner', '__return_false' );
}
