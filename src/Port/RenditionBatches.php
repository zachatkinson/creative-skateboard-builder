<?php
/**
 * One batch of the update's renditions step.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One batch of the update's renditions step, as the migrations ask it: a port, as `src/Install` reaches services only
 * through ports (deptrac), and new in 1.7.0, given only by its container (D-1352).
 *
 * @since 1.7.0
 */
interface RenditionBatches {

	/**
	 * Queue one batch's jobs: of the drawn parts after an ID, in ID order, up to so many read, the index job of each whose
	 * layer image has not one rendition.
	 *
	 * @since 1.7.0
	 *
	 * @param int $after The last part ID the batch before read, or 0 for the first.
	 * @param int $most  How many parts a batch reads.
	 * @return array{queued: int, last: int|null} How many parts' jobs were asked for, and the last ID read, or null
	 *                                            when no part is left after the batch.
	 */
	public function after( int $after, int $most ): array;
}
