<?php
/**
 * The print files approved lines are owed, queued again.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\HoldingOrders;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\OrderStanding;
use CreativeBranding\SkateboardBuilder\Port\Queue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deactivation cancels the job that makes an approved line's print file, and nothing queued it again: the line stayed
 * approved with no file, and the box said it was being made (the release audit's UPD-3, D-2835). Each activation
 * queues one walk of the graphics, in the background, which queues the print job again for each approved line of an
 * order not ended that has no print file. It reads the graphics a page at a time, as the retention does, and goes on
 * in another job where there are more.
 *
 * @since 1.10.0
 */
final class PrintsOwed {

	/**
	 * The background job that walks the graphics, with how many an earlier run read. `Support\GraphicLineKeys::OWED`
	 * is its name for the queue's group and deactivation.
	 *
	 * @since 1.10.0
	 */
	public const string JOB = 'cbuild_requeue_print_files';

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicStore   $store   The graphics' records, which name the orders holding each.
	 * @param GraphicReviews $reviews Each order's graphic lines.
	 * @param Queue          $queue   The background jobs.
	 * @param OrderStanding  $orders  Whether an order ended, so nothing of it prints (D-2692, D-3021).
	 */
	public function __construct( private GraphicStore $store, private GraphicReviews $reviews, private Queue $queue, private OrderStanding $orders ) {}

	/**
	 * Queue the print job for each approved line with no print file, from the graphic a run stopped at. How many
	 * were queued.
	 *
	 * @since 1.10.0
	 *
	 * @param int $from How many graphics, the oldest first, an earlier run read; 0 for the first, and for anything less.
	 */
	public function run( int $from ): int {
		$from   = max( 0, $from );
		$queued = 0;
		$pages  = 0;
		do {
			$page = $this->store->page( $from, GraphicJobs::BATCH );
			// The page's graphics by the orders holding them, so each order is read once (the 1.11.0 audit's ALL-C-18).
			$held = array();
			foreach ( $page->graphics as $graphic ) {
				foreach ( HoldingOrders::of( $graphic ) as $order ) {
					$held[ $order ][ $graphic->token ] = $graphic->token;
				}
			}
			foreach ( $held as $order => $tokens ) {
				$queued += $this->owed( $order, $tokens );
			}
			$from += $page->read();
			$more  = GraphicJobs::BATCH === $page->read();
			++$pages;
		} while ( $more && $pages < GraphicJobs::PAGES );
		if ( $more ) {
			$this->queue->enqueueDistinct( self::JOB, array( 'from' => $from ) );
		}
		return $queued;
	}

	/**
	 * Queue the print job for an order's approved lines of the graphics it holds that have no print file. How many.
	 *
	 * @param int                   $order  The order's ID.
	 * @param array<string, string> $tokens The tokens of the graphics it holds, each by itself.
	 */
	private function owed( int $order, array $tokens ): int {
		if ( $this->orders->ended( $order ) ) {
			return 0;
		}
		$queued = 0;
		foreach ( $this->reviews->lines( $order ) as $item => $line ) {
			if ( isset( $tokens[ $line['line']->token ] ) && ReviewState::Approved === $line['review']->state && '' === $line['print'] ) {
				PrintJob::queue( $this->queue, $order, $item );
				++$queued;
			}
		}
		return $queued;
	}
}
