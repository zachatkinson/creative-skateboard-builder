<?php
/**
 * The background jobs' Site Health test.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Health;

use Closure;
use CreativeBranding\SkateboardBuilder\Admin\ImportScreen;
use CreativeBranding\SkateboardBuilder\Install\Migrations\StuckMigrations;
use CreativeBranding\SkateboardBuilder\Port\MigrationStore;
use CreativeBranding\SkateboardBuilder\Service\Health;
use CreativeBranding\SkateboardBuilder\Support\FailedJobs;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The background jobs' test on Tools > Site Health: an import stopped or left without a job, a data update that keeps
 * failing, or failed jobs counted, in the shop's words. Split from `SiteHealth`, which registers it (the 1.10.0 audit's
 * ALL-G-3).
 *
 * @phpstan-import-type Result from HealthResult
 *
 * @since 1.11.0
 */
final class JobsVerdict {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param Closure(): Health         $health     Builds the verdicts, when the test runs.
	 * @param Closure(): MigrationStore $migrations Builds the data updates' states, when the test runs.
	 */
	public function __construct( private Closure $health, private Closure $migrations ) {}

	/**
	 * The test of the background jobs.
	 *
	 * @since 1.11.0
	 *
	 * @return Result
	 */
	public function result(): array {
		$verdict = ( $this->health )()->jobs();
		$import  = ActionLink::to( ImportScreen::url(), __( 'Open Import and export', 'creative-skateboard-builder' ) );
		if ( Health::IMPORT_FAILED === $verdict['code'] ) {
			return HealthResult::of( SiteHealth::TEST_JOBS, $verdict['status'], __( 'The skateboard builder\'s last specs import stopped before its end', 'creative-skateboard-builder' ), sprintf( /* translators: %s: the log's source, creative-skateboard-builder. */ __( 'A batch of the import failed four times, so the parts after it were not written. Import the file again: a part already written takes the same values. WooCommerce > Status > Logs has the reason, under %s.', 'creative-skateboard-builder' ), Options::LOG_SOURCE ), $import );
		}
		if ( Health::IMPORT_STALLED === $verdict['code'] ) {
			return HealthResult::of( SiteHealth::TEST_JOBS, $verdict['status'], __( 'The skateboard builder\'s specs import has no job left to run it', 'creative-skateboard-builder' ), __( 'An import is part way through and nothing is queued to go on, as happens when the plugin is switched off while one runs. Opening Import and export starts it again from where it stopped.', 'creative-skateboard-builder' ), $import );
		}
		$stuck = StuckMigrations::first( ( $this->migrations )()->states() );
		if ( null !== $stuck ) {
			/* translators: 1: an update's name, as the log names it. 2: how many times it has failed. */
			$label = sprintf( _n( 'The skateboard builder\'s data update %1$s has failed %2$s time', 'The skateboard builder\'s data update %1$s has failed %2$s times', $stuck->attempts, 'creative-skateboard-builder' ), $stuck->key, number_format_i18n( $stuck->attempts ) );
			$logs  = ActionLink::to( admin_url( 'admin.php?page=wc-status&tab=logs' ), __( 'Open the logs', 'creative-skateboard-builder' ) );
			return HealthResult::of( SiteHealth::TEST_JOBS, Health::RECOMMENDED, $label, sprintf( /* translators: %s: the log's source, creative-skateboard-builder. */ __( 'An update to the builder\'s data is tried again each hour until it finishes. Until then, the builder may show what it held before. WooCommerce > Status > Logs has each failure\'s reason, under %s.', 'creative-skateboard-builder' ), Options::LOG_SOURCE ), $logs );
		}
		if ( Health::JOBS_FAILED !== $verdict['code'] ) {
			return HealthResult::of( SiteHealth::TEST_JOBS, $verdict['status'], __( 'No background job of the skateboard builder has failed', 'creative-skateboard-builder' ), __( 'The builder indexes parts, writes imports, deletes shoppers\' graphics that are due and makes print files in the background. A job that fails shows here.', 'creative-skateboard-builder' ), '' );
		}
		/* translators: %s: a number of jobs. */
		$label   = sprintf( _n( '%s background job of the skateboard builder has failed', '%s background jobs of the skateboard builder have failed', $verdict['failed'], 'creative-skateboard-builder' ), number_format_i18n( $verdict['failed'] ) );
		$says    = sprintf( /* translators: %s: the log's source, creative-skateboard-builder. */ __( 'What a failed job was doing is not done: a part may be indexed with what it held before, a shopper\'s graphic kept past its time, or an approved graphic left without its print file. The Catalogue check lists the parts that need fixing, an order\'s notes say how its print file went, and WooCommerce > Status > Logs has each failure\'s reason, under %s.', 'creative-skateboard-builder' ), Options::LOG_SOURCE );
		$actions = ActionLink::to( admin_url( FailedJobs::ADDRESS ), __( 'See the failed jobs', 'creative-skateboard-builder' ) )
			. ' | ' . CheckLink::html();
		return HealthResult::of( SiteHealth::TEST_JOBS, $verdict['status'], $label, $says, $actions );
	}
}
