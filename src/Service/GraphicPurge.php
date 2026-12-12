<?php
/**
 * Deleting shoppers' graphics on the retention.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\HoldingOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicKept;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicRetention;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicPage;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;
use CreativeBranding\SkateboardBuilder\Port\Logger;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use DateTimeImmutable;
use Throwable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The daily job (`GraphicJobs::PURGE`): every graphic whose retention has run out, on the Clock, is deleted (spec:
 * Your own graphic, Retention). One no order holds, or whose orders are gone, ends its days after it came, or from
 * 1.10.0 after its orders let it go, where that is later; one orders hold ends its days after the last of them is
 * completed, and is kept while any is not (`GraphicKept`, D-2448, D-2496, D-2507). A batch is read, its due graphics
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
	 * @param Logger           $logger    Where a run that failed is said (D-2276).
	 */
	public function __construct( private GraphicStore $store, private GraphicOrders $orders, private GraphicTerms $terms, private GraphicRemoval $removal, private Clock $clock, private Queue $queue, private GraphicLeftovers $leftovers, private Logger $logger ) {}

	/**
	 * The graphics' folder, which a page's deletions list once, from 1.10.0 (D-2729); null before.
	 *
	 * @var GraphicFiles|null
	 */
	private ?GraphicFiles $folder = null;

	/**
	 * A copy that lists the folder once for each page it deletes, from 1.10.0 (D-2729). Called only from the
	 * container's additions (D-208).
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicFiles $folder The graphics' folder.
	 */
	public function withFolder( GraphicFiles $folder ): self {
		$copy         = clone $this;
		$copy->folder = $folder;
		return $copy;
	}

	/**
	 * Delete the graphics that are due, from the one a run stopped at. How many were deleted.
	 *
	 * @since 1.9.0
	 *
	 * @param int $from How many graphics, the oldest first, an earlier run kept before it stopped; 0 for the day's run,
	 *                  and for anything less.
	 * @throws Throwable What a run threw, once logged, so the queue marks it failed (D-2276).
	 */
	public function run( int $from ): int {
		try {
			return $this->from( $from );
		} catch ( Throwable $failed ) {
			// Said for the shop, by the class and code alone, and thrown again so the queue marks it failed and Site Health
			// counts it (UPD-2, D-2276).
			$this->logger->log(
				Logger::ERROR,
				'The graphics\' retention failed; the graphics due were not all deleted.',
				array(
					'class' => $failed::class,
					'code'  => $failed->getCode(),
				) 
			);
			throw $failed;
		}
	}

	/**
	 * Sweep the folder's leftover files. A sweep that throws is said in the log, by its class and code alone, and the
	 * day's retention goes on: a folder that can't be read no longer keeps the records past their days (the release
	 * audit's UPD-5, D-2836).
	 *
	 * @param int $before The moment files with no record must be older than, as a UTC timestamp.
	 */
	private function sweep( int $before ): void {
		try {
			$this->leftovers->sweep( $before );
		} catch ( Throwable $failed ) {
			$this->logger->log(
				Logger::ERROR,
				'The sweep of shoppers\' graphics\' leftover files failed; the retention went on.',
				array(
					'class' => $failed::class,
					'code'  => $failed->getCode(),
				)
			);
		}
	}

	/**
	 * Delete the graphics that are due, from where a run stopped. How many were deleted.
	 *
	 * @param int $from Where to start.
	 */
	private function from( int $from ): int {
		$retention = $this->terms->retention();
		$now       = $this->clock->now();
		$from      = max( 0, $from );
		if ( 0 === $from ) {
			$this->sweep( $now->getTimestamp() - $retention->unorderedDays * DAY_IN_SECONDS );
		}
		$deleted = 0;
		$pages   = 0;
		do {
			$page            = $this->store->page( $from, GraphicJobs::BATCH );
			[ $gone, $kept ] = $this->worked( $page, $retention, $now );
			$deleted        += $gone;
			$from           += $kept;
			// Counted by the records read, readable or not, so one that can't be read never ends the run early (D-2273).
			$more = GraphicJobs::BATCH === $page->read();
			++$pages;
		} while ( $more && $pages < GraphicJobs::PAGES );
		if ( $more ) {
			$this->queue->enqueueDistinct( GraphicJobs::PURGE, array( 'from' => $from ) );
		}
		return $deleted;
	}

	/**
	 * Delete a page's due records: how many graphics were deleted, and how many records were kept, which the next read
	 * passes over; the ones deleted are gone from under it. A graphic whose file wasn't deleted is kept (D-2271). A
	 * record that can't be read goes on the same rule, from when it was recorded, and at once where that can't be read
	 * (D-2273).
	 *
	 * @param GraphicPage       $page      The page.
	 * @param GraphicRetention  $retention The shop's retention.
	 * @param DateTimeImmutable $now       Now.
	 * @return array{int, int}
	 */
	private function worked( GraphicPage $page, GraphicRetention $retention, DateTimeImmutable $now ): array {
		$held = $this->held( $page );
		// An order that ended where its status change never reached the plugin lets go all the same (A-5, D-2690).
		$ended = EndedOrders::of( $this->orders, array_keys( $held ) );
		// The page's graphics with the folder listed once, not twice for each (D-2729).
		$deleted = FolderBatch::over(
			$this->folder,
			function () use ( $page, $retention, $ended, $held, $now ): int {
				$removed = 0;
				foreach ( $page->graphics as $graphic ) {
					if ( self::kept( $retention, $graphic, $ended )->due( $held, $now ) && $this->removal->remove( $graphic ) ) {
						++$removed;
					}
				}
				return $removed;
			}
		);
		$kept    = count( $page->graphics ) - $deleted;
		foreach ( $page->unreadable as $record ) {
			if ( null === $record->uploaded || ( new GraphicKept( $retention, $record->uploaded, null, array( $record->order ) ) )->due( $held, $now ) ) {
				$this->store->discard( $record->id );
				continue;
			}
			++$kept;
		}
		return array( $deleted, $kept );
	}

	/**
	 * When a graphic goes, its orders that ended let go of it from when each was last changed (A4's audit, A-5,
	 * D-2690).
	 *
	 * @param GraphicRetention              $retention The shop's retention.
	 * @param Graphic                       $graphic   The graphic.
	 * @param array<int, DateTimeImmutable> $ended     The page's orders that ended, each with when it was last changed.
	 */
	private static function kept( GraphicRetention $retention, Graphic $graphic, array $ended ): GraphicKept {
		$orders   = array();
		$released = $graphic->released;
		foreach ( HoldingOrders::of( $graphic ) as $order ) {
			if ( ! isset( $ended[ $order ] ) ) {
				$orders[] = $order;
				continue;
			}
			$released = null === $released ? $ended[ $order ] : max( $released, $ended[ $order ] );
		}
		return new GraphicKept( $retention, $graphic->uploaded, $released, $orders );
	}

	/**
	 * The page's orders that are there, each with when it was completed, read at once (COH-14, D-2289).
	 *
	 * @param GraphicPage $page The page.
	 * @return array<int, DateTimeImmutable|null>
	 */
	private function held( GraphicPage $page ): array {
		$orders = array();
		foreach ( $page->graphics as $graphic ) {
			array_push( $orders, ...HoldingOrders::of( $graphic ) );
		}
		foreach ( $page->unreadable as $record ) {
			$orders[] = $record->order;
		}
		$orders = array_values( array_unique( array_filter( $orders, static fn( int $order ): bool => $order > 0 ) ) );
		return array() === $orders ? array() : $this->orders->held( $orders );
	}
}
