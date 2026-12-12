<?php
/**
 * The print files approved lines are owed, asked for where any graphic is kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deactivation cancels `cbuild_make_print_file` with every job, and nothing queued it again: a line approved just
 * before stayed approved with no print file (the release audit's UPD-3, D-2835). Each activation queues the walk
 * `Service\PrintsOwed::run()` makes, once, where any graphic's record is kept, as `GraphicPurgeOwed` does for the
 * retention; a site that never took a graphic gets no job.
 *
 * @since 1.10.0
 */
final class PrintFilesOwed {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicStore $store The graphics' records.
	 * @param Queue        $queue The queue.
	 */
	public function __construct( private GraphicStore $store, private Queue $queue ) {}

	/**
	 * Queue the walk where a graphic is kept and it is not queued.
	 *
	 * @since 1.10.0
	 */
	public function ensure(): void {
		if ( $this->store->page( 0, 1 )->read() > 0 ) {
			$this->queue->enqueueDistinct( GraphicLineKeys::OWED, array( 'from' => 0 ) );
		}
	}
}
