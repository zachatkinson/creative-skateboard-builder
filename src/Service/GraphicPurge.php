<?php
/**
 * Deleting shoppers' graphics on the retention.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicJobs;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicTerms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The daily job (`GraphicJobs::PURGE`): every graphic whose retention has run out, on the Clock, is deleted (spec:
 * Your own graphic, Retention). One no order holds, or whose order is gone, ends its days after it came; one an order
 * holds ends its days after that order is completed, and is kept while it is not. Every graphic is read, a batch at a
 * time, before any is deleted, so a delete never moves a page under the read.
 *
 * @since 1.9.0
 */
final class GraphicPurge {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicStore   $store   The records.
	 * @param GraphicOrders  $orders  The orders that hold them.
	 * @param GraphicTerms   $terms   The shop's retention.
	 * @param GraphicRemoval $removal Deletes one.
	 * @param Clock          $clock   Now.
	 */
	public function __construct( private GraphicStore $store, private GraphicOrders $orders, private GraphicTerms $terms, private GraphicRemoval $removal, private Clock $clock ) {}

	/**
	 * Delete every graphic that is due. How many were deleted.
	 *
	 * @since 1.9.0
	 */
	public function run(): int {
		$retention = $this->terms->retention();
		$now       = $this->clock->now();
		$due       = array();
		$from      = 0;
		do {
			$page = $this->store->page( $from, GraphicJobs::BATCH );
			foreach ( $page as $graphic ) {
				$held = $graphic->ordered() && $this->orders->exists( $graphic->order );
				if ( $retention->due( $graphic->uploaded, $held, $held ? $this->orders->completedAt( $graphic->order ) : null, $now ) ) {
					$due[] = $graphic;
				}
			}
			$from += GraphicJobs::BATCH;
			$more  = GraphicJobs::BATCH === count( $page );
		} while ( $more );
		array_walk( $due, fn( Graphic $graphic ) => $this->removal->remove( $graphic ) );
		return count( $due );
	}
}
