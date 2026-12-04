<?php
/**
 * Runs the parts table's upkeep jobs.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Hooks;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\PartsUpkeepJobs;
use CreativeBranding\SkateboardBuilder\Support\Cast;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The jobs `Port\PartsUpkeep::REFILL` and `::PURGE` (PERF-1, PERF-11, D-1773), wherever Action Scheduler runs.
 * `IndexHooks` attaches them beside the index's own jobs, so the container builds nothing more at boot; the jobs'
 * service is built when one runs.
 *
 * @since 1.7.0
 */
final class PartsUpkeepHooks {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param Closure(): PartsUpkeepJobs $jobs Builds the jobs' service, when one runs.
	 */
	public function __construct( private Closure $jobs ) {}

	/**
	 * The job that reads aged rows again, a batch a run.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $after The last part the run before read; 0 for the first.
	 */
	public function refill( mixed $after = 0 ): void {
		( $this->jobs )()->refill( Cast::int( $after ) );
	}

	/**
	 * The daily job that deletes the rows no request has read for a day.
	 *
	 * @since 1.7.0
	 */
	public function purge(): void {
		( $this->jobs )()->purge();
	}
}
