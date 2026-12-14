<?php
/**
 * The background job that makes a line's print file.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Queue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Queues `GraphicApproval::PRINT_JOB` for a line, once however often it is asked, with the arguments the print file's
 * hook reads (`Order\PrintFileHooks::make( $order, $item )`). Approving a line, making its file again and the walk of
 * the files owed each wrote them (the 1.11.0 audit's ALL-C-3, D-3332). A class of its own, as `GraphicApproval` is
 * 1.10.0's (D-1351).
 *
 * @since 1.11.0
 */
final class PrintJob {

	/**
	 * Queue the job that makes a line's print file, unless it already waits.
	 *
	 * @since 1.11.0
	 *
	 * @param Queue $queue The background queue.
	 * @param int   $order The order's ID.
	 * @param int   $item  The line's ID.
	 */
	public static function queue( Queue $queue, int $order, int $item ): void {
		$queue->enqueueDistinct(
			GraphicApproval::PRINT_JOB,
			array(
				'order' => $order,
				'item'  => $item,
			)
		);
	}
}
