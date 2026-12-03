<?php
/**
 * The update harness's quiet queue (#232, D-1532): while tools/upgrade.sh measures the classes a queue run of the
 * previous release loads (D-1352), no runner but its own WP-CLI run takes a job. A runner a page request or WP-Cron
 * started could claim the measure's jobs before WP-CLI's run, from a request that began before the recorder was in
 * place, so the queue kind recorded nothing, as lane 3 saw under load (both runners on jobs 5008 and 5029 in the same
 * second, "deleted by another process").
 *
 * - `action_scheduler_allow_async_request_runner` is false, so no page request starts Action Scheduler's async runner
 *   (WooCommerce 11.3.1, packages/action-scheduler/classes/ActionScheduler_QueueRunner.php, maybe_dispatch_async_request());
 * - WP-Cron is off for its requests (DISABLE_WP_CRON, read by wp_cron() on `init`, after the must-use plugins load);
 * - `cbuild_upgrade_probe`, a job of the harness's own group, has a handler that does nothing: run by WP-CLI on the
 *   previous release, it is a queue run that always happens, so an empty queue kind means the recorder broke.
 *
 * upgrade.sh puts it in wp-content/mu-plugins for the measure alone, and takes it away before the update.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_filter( 'action_scheduler_allow_async_request_runner', '__return_false', PHP_INT_MAX );
if ( ! defined( 'DISABLE_WP_CRON' ) ) {
	define( 'DISABLE_WP_CRON', true );
}
add_action( 'cbuild_upgrade_probe', '__return_null' );
