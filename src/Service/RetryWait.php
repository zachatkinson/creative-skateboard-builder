<?php
/**
 * How long a background job waits before it is tried again.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The background jobs' retry schedule, written once: each job keeps its own first wait (`IndexJobs::RETRY_AFTER`,
 * `SpecImport::RETRY_AFTER`), and each later retry waits twice as long as the one before (the whole service read's
 * W2-1, D-3928). A class of its own, as both jobs are earlier releases' (D-1351).
 *
 * @since 1.13.0
 */
final class RetryWait {

	/**
	 * The seconds to wait before the next try.
	 *
	 * @since 1.13.0
	 *
	 * @param int $first          The job's first wait, in seconds.
	 * @param int $failuresBefore How many times the job failed before the failure just met: 0 for the first.
	 */
	public static function after( int $first, int $failuresBefore ): int {
		return $first * 2 ** max( 0, $failuresBefore );
	}
}
