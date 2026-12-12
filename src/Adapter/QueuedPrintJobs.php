<?php
/**
 * Whether a line's print file is being made, by Action Scheduler.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\PrintJobs;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `as_has_scheduled_action()` finds an action pending or running with the hook, the arguments and the group
 * (WooCommerce 11.3.1, packages/action-scheduler/functions.php:399-411). The arguments are those
 * `Service\GraphicApproval` queues the job with, in its order.
 *
 * @since 1.10.0
 */
final class QueuedPrintJobs implements PrintJobs {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function making( int $order, int $item ): bool {
		if ( ! function_exists( 'as_has_scheduled_action' ) ) {
			return false;
		}
		return as_has_scheduled_action(
			GraphicLineKeys::JOB,
			array(
				'order' => $order,
				'item'  => $item,
			),
			GraphicLineKeys::PRINT_GROUP
		);
	}
}
