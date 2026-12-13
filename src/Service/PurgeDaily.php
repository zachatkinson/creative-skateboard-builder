<?php
/**
 * The retention's daily job, queued.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\Queue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one line that queues the graphics' retention, daily from a day on and never twice, for the two services that
 * ask: an upload kept (`GraphicUploads`) and an upload a full site refuses (`UploadAdmission`; UPD-1, D-2274), split
 * in 1.10.0 (the release audit's ALL-C-3, D-2980). `Install\GraphicPurgeOwed` queues the same job and may not reach a
 * service (deptrac), so it keeps its own line.
 *
 * @since 1.10.0
 */
final class PurgeDaily {

	/**
	 * Queue the job, where it is not.
	 *
	 * @since 1.10.0
	 *
	 * @param Queue $queue The background queue.
	 * @param Clock $clock Now.
	 */
	public static function queue( Queue $queue, Clock $clock ): void {
		$queue->recurringUnique( $clock->now()->getTimestamp() + GraphicJobs::EVERY, GraphicJobs::EVERY, GraphicJobs::PURGE );
	}
}
