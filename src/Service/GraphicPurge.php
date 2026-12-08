<?php
/**
 * Deleting shoppers' graphics on the retention.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\Queue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The daily job (`GraphicJobs::PURGE`): every graphic whose retention has run out, on the Clock, is deleted (spec:
 * Your own graphic, Retention). One no order holds, or whose order is gone, ends its days after it came; one an order
 * holds ends its days after that order is completed, and is kept while it is not. A batch is read, its due graphics
 * deleted, and the next read past the ones it kept, so a delete never moves a page under the read and nothing due waits
 * in memory. A run reads at most `GraphicJobs::PAGES` batches and queues the next run from where it stopped, so a site
 * with many graphics is worked through in steps that each fit a request (audit #5, D-2223). The day's run first deletes
 * the files with no record older than the retention for a graphic no order holds (`GraphicLeftovers`, D-2272).
 *
 * @since 1.9.0
 */
final class GraphicPurge {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicStore     $store   The records.
	 * @param GraphicOrders    $orders  The orders that hold them.
	 * @param GraphicTerms     $terms   The shop's retention.
	 * @param GraphicRemoval   $removal Deletes one.
	 * @param Clock            $clock   Now.
	 * @param Queue            $queue     Where the next run goes, where one run did not read them all.
	 * @param GraphicLeftovers $leftovers The files whose records went by another path.
	 */
	public function __construct( private GraphicStore $store, private GraphicOrders $orders, private GraphicTerms $terms, private GraphicRemoval $removal, private Clock $clock, private Queue $queue, private GraphicLeftovers $leftovers ) {}

	/**
	 * Delete the graphics that are due, from the one a run stopped at. How many were deleted.
	 *
	 * @since 1.9.0
	 *
	 * @param int $from How many graphics, the oldest first, an earlier run kept before it stopped; 0 for the day's run,
	 *                  and for anything less.
	 */
	public function run( int $from ): int {
		$retention = $this->terms->retention();
		$now       = $this->clock->now();
		$from      = max( 0, $from );
		if ( 0 === $from ) {
			$this->leftovers->sweep( $now->getTimestamp() - $retention->unorderedDays * DAY_IN_SECONDS );
		}
		$deleted = 0;
		$pages   = 0;
		do {
			$page = $this->store->page( $from, GraphicJobs::BATCH );
			foreach ( $page as $graphic ) {
				$held = $graphic->ordered() && $this->orders->exists( $graphic->order );
				if ( $retention->due( $graphic->uploaded, $held, $held ? $this->orders->completedAt( $graphic->order ) : null, $now ) && $this->removal->remove( $graphic ) ) {
					++$deleted;
					continue;
				}
				// Kept, or its file not deleted, so the next read passes over it; the ones deleted are gone from under it.
				++$from;
			}
			$more = GraphicJobs::BATCH === count( $page );
			++$pages;
		} while ( $more && $pages < GraphicJobs::PAGES );
		if ( $more ) {
			$this->queue->enqueueDistinct( GraphicJobs::PURGE, array( 'from' => $from ) );
		}
		return $deleted;
	}
}
