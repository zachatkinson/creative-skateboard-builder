<?php
/**
 * Port: whether a line's print file is being made.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order's box said "being made" for every approved line with no print file, though the job had failed or been
 * cancelled and none would come (the release audit's UPD-3, D-2835). The queue says whether one waits or runs. A port
 * of its own: `Queue` shipped before 1.10.0 and gains no member (D-1351).
 *
 * @since 1.10.0
 */
interface PrintJobs {

	/**
	 * Whether a job to make the line's print file waits or runs.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function making( int $order, int $item ): bool;
}
