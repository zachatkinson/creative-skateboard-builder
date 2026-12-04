<?php
/**
 * The upkeep jobs owed where nothing queued them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\ImportExpiry;
use CreativeBranding\SkateboardBuilder\Port\ImportStore;
use CreativeBranding\SkateboardBuilder\Port\PartsUpkeep;
use CreativeBranding\SkateboardBuilder\Port\Queue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PRIVACY.md promises a waiting import, with the ID of the user who sent its file, is gone an hour and a second after
 * the file was read at most, when the job `cbuild_import_expiry` deletes it (D-1584). Only a file read queues that job.
 * An import 1.6.0 left waiting, which had no such job, and one waiting when the plugin was deactivated, which cancels
 * every job, kept the ID until someone opened the Import screen (SEC-10, UPD-2). The update's migration and each
 * activation queue it again, at its hour or now where that has passed (D-1768).
 *
 * An import in hand of any status gets the job: the job asks `SpecImport::state()`, which forgets only a waiting
 * import past its hour, so a running one is left as it is.
 *
 * The parts table's daily purge (S12-10, D-1773) is queued here too, for the same reasons: the update from 1.6.0 and
 * each activation, since deactivation cancels it.
 *
 * @since 1.7.0
 */
final class UpkeepOwed {

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param ImportStore $store Where the import in hand is kept.
	 * @param Queue       $queue The queue.
	 * @param Clock       $clock Now.
	 */
	public function __construct( private ImportStore $store, private Queue $queue, private Clock $clock ) {}

	/**
	 * Queue the expiry for the import in hand, where none waits, and the parts table's daily purge, where it is not
	 * queued, a day from now.
	 *
	 * @since 1.7.0
	 */
	public function ensure(): void {
		$this->queue->recurringUnique( $this->clock->now()->getTimestamp() + DAY_IN_SECONDS, DAY_IN_SECONDS, PartsUpkeep::PURGE );
		$state = $this->store->load();
		if ( null === $state || $this->queue->isPending( ImportExpiry::JOB ) ) {
			return;
		}
		$read = is_int( $state['at'] ?? null ) ? $state['at'] : 0;
		$this->queue->scheduleUnique( max( $this->clock->now()->getTimestamp(), $read + ImportExpiry::KEEP + 1 ), ImportExpiry::JOB );
	}
}
