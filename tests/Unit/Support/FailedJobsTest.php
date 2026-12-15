<?php
/**
 * The list of failed background jobs, addressed from one place.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Support;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-10 (D-3561): Site Health's "See the failed jobs" and the Catalogue check's "Background
 * work" each wrote Action Scheduler's failed list's address. It is written once, in `Support\FailedJobs`.
 */
final class FailedJobsTest extends TestCase {

	public function test_the_failed_jobs_address_is_written_once(): void {
		self::assertSame( array( 'Support/FailedJobs.php' ), SourceCode::holding( 'tab=action-scheduler&status=failed' ) );
	}
}
