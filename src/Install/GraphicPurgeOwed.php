<?php
/**
 * The graphics' retention job, owed where any graphic is kept.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\Queue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deactivation cancels `cbuild_purge_graphics` with every upkeep job, and before 1.9.0's release audit only an upload
 * queued it again, which a site holding as many graphics as `graphic_site_count` allows never reaches: shoppers'
 * images then stayed past the retention PRIVACY.md promises, for good (audit UPD-1, SEC-2, D-2274). Each activation
 * queues it again where any graphic's record is kept, a day from now, as `UpkeepOwed` does for the other upkeep; a site
 * that never took a graphic gets no job (D-2107). A class of its own: `UpkeepOwed` shipped in 1.7.0 and takes no new
 * collaborator (D-1351, D-1450).
 *
 * @since 1.9.0
 */
final class GraphicPurgeOwed {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicStore $store The graphics' records.
	 * @param Queue        $queue The queue.
	 * @param Clock        $clock Now.
	 */
	public function __construct( private GraphicStore $store, private Queue $queue, private Clock $clock ) {}

	/**
	 * Queue the retention's daily job where a graphic is kept and it is not queued.
	 *
	 * @since 1.9.0
	 */
	public function ensure(): void {
		if ( $this->store->page( 0, 1 )->read() > 0 ) {
			$this->queue->recurringUnique( $this->clock->now()->getTimestamp() + GraphicJobs::EVERY, GraphicJobs::EVERY, GraphicJobs::PURGE );
		}
	}
}
