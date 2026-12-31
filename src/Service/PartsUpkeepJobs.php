<?php
/**
 * The parts table's background upkeep.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\KitCache;
use CreativeBranding\SkateboardBuilder\Port\PartRows;
use CreativeBranding\SkateboardBuilder\Port\PartsUpkeep;
use CreativeBranding\SkateboardBuilder\Port\PriceContext;
use CreativeBranding\SkateboardBuilder\Port\Queue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The two jobs of `Port\PartsUpkeep` (PERF-1, PERF-11, D-1773):
 *
 * - **The refill.** A brand's or an attribute's term edit ages every row, in every price context, rather than deleting
 *   it with its look and card. The job reads again, a batch a run, the aged rows of the price context it runs in, a
 *   background job's (the shop's own, as a reindex warms them, issue #28), so a visitor's first request after the edit
 *   finds them read. A row of another context is read by the first request that needs it, as one an hour old is.
 * - **The purge.** Daily, the rows no request has read for a day are deleted, a batch at a time: a price context no
 *   one is shown any more, or a part that left every slot.
 *
 * @since 1.7.0
 */
final class PartsUpkeepJobs {

	/**
	 * How many batches a purge deletes in one run, at most; the rest wait a day.
	 *
	 * @since 1.7.0
	 */
	public const int PURGE_RUNS = 50;

	/**
	 * Constructor.
	 *
	 * @since 1.7.0
	 *
	 * @param KitCache     $kits   Reads parts from the shop and keeps their rows.
	 * @param PartRows     $rows   The parts table's rows, by their read time.
	 * @param PriceContext $prices The price context the job runs in.
	 * @param Queue        $queue  The queue, for the next batch.
	 * @param Clock        $clock  Now.
	 */
	public function __construct( private KitCache $kits, private PartRows $rows, private PriceContext $prices, private Queue $queue, private Clock $clock ) {}

	/**
	 * Read again the next batch of aged rows after a part, and queue the batch after it while one is full.
	 *
	 * @since 1.7.0
	 *
	 * @param int $after The last part read before; 0 for the first.
	 */
	public function refill( int $after ): void {
		$until = $this->clock->now()->getTimestamp() - PartsUpkeep::AGED;
		$ids   = $this->rows->readBy( $this->prices->key(), $until, max( 0, $after ), PartsUpkeep::BATCH );
		if ( array() === $ids ) {
			return;
		}
		// A part no slot offers now is skipped and stays aged, for the purge; the walk goes on past it by its ID.
		$this->kits->warm( ...$ids );
		if ( count( $ids ) === PartsUpkeep::BATCH ) {
			$this->queue->enqueue( PartsUpkeep::REFILL, array( 'after' => $ids[ count( $ids ) - 1 ] ) );
		}
	}

	/**
	 * Delete the rows no request has read for a day.
	 *
	 * @since 1.7.0
	 *
	 * @return int How many were deleted.
	 */
	public function purge(): int {
		$before  = $this->clock->now()->getTimestamp() - PartsUpkeep::UNREAD;
		$deleted = 0;
		for ( $run = 0; $run < self::PURGE_RUNS; $run++ ) {
			$batch    = $this->rows->purge( $before, PartsUpkeep::BATCH );
			$deleted += $batch;
			if ( $batch < PartsUpkeep::BATCH ) {
				break;
			}
		}
		return $deleted;
	}
}
