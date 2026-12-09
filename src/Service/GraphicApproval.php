<?php
/**
 * Staff approve a shopper's graphic for print, or refuse it with a reason and a refund.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\Queue;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing prints before staff approve it (spec: Proof, rights, approval and the print file (A3); D-2206). Approval
 * queues the print file; refusal refunds the deck's line first, and a line WooCommerce does not refund stays waiting.
 * A refused line lets its graphic go, on the unordered clock from the refusal (D-2496).
 * Each line is decided once.
 *
 * @since 1.10.0
 */
final class GraphicApproval {

	/**
	 * The background job that makes an approved line's print file, with the order's and the line's IDs.
	 *
	 * @since 1.10.0
	 */
	public const string PRINT_JOB = 'cbuild_make_print_file';

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicReviews $reviews The orders' graphics.
	 * @param Clock          $clock   The time.
	 * @param Queue          $queue   The background jobs.
	 * @param GraphicRelease $release Lets a refused line's graphic go (D-2496, D-2507).
	 */
	public function __construct( private GraphicReviews $reviews, private Clock $clock, private Queue $queue, private GraphicRelease $release ) {}

	/**
	 * Approve a line's graphic, and queue its print file; or say why not.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 * @param int $by    Who approves it.
	 */
	public function approve( int $order, int $item, int $by ): ?ReviewRefusal {
		$found = $this->reviews->lines( $order )[ $item ] ?? null;
		if ( null === $found ) {
			return ReviewRefusal::Missing;
		}
		$approved = $found['review']->approve( $by, $this->clock->now() );
		if ( null === $approved ) {
			return ReviewRefusal::Decided;
		}
		$this->reviews->decide( $order, $item, $approved );
		$this->queue->enqueueDistinct(
			self::PRINT_JOB,
			array(
				'order' => $order,
				'item'  => $item,
			) 
		);
		return null;
	}

	/**
	 * Queue an approved line's print file again, as after a change to the printing settings; or say why not.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function again( int $order, int $item ): ?ReviewRefusal {
		$found = $this->reviews->lines( $order )[ $item ] ?? null;
		if ( null === $found ) {
			return ReviewRefusal::Missing;
		}
		if ( ReviewState::Approved !== $found['review']->state ) {
			return ReviewRefusal::NotApproved;
		}
		$this->queue->enqueueDistinct(
			self::PRINT_JOB,
			array(
				'order' => $order,
				'item'  => $item,
			) 
		);
		return null;
	}

	/**
	 * Refuse a line's graphic for one of the shop's reasons, refunding the line; or say why not.
	 *
	 * @since 1.10.0
	 *
	 * @param int          $order   The order's ID.
	 * @param int          $item    The line's ID.
	 * @param string       $reason  The reason chosen.
	 * @param list<string> $reasons The shop's reasons, as offered.
	 * @param int          $by      Who refuses it.
	 * @param string       $byHand  The note for staff where the payment's gateway can't send the refund (D-2509).
	 */
	public function refuse( int $order, int $item, string $reason, array $reasons, int $by, string $byHand ): ?ReviewRefusal {
		$found = $this->reviews->lines( $order )[ $item ] ?? null;
		if ( null === $found ) {
			return ReviewRefusal::Missing;
		}
		$refused = in_array( $reason, $reasons, true ) ? $found['review']->refuse( $reason, $by, $this->clock->now() ) : null;
		if ( null === $refused ) {
			return $found['review']->decided() ? ReviewRefusal::Decided : ReviewRefusal::NoReason;
		}
		if ( ! $this->reviews->refund( $order, $item, $reason, $byHand ) ) {
			return ReviewRefusal::NotRefunded;
		}
		$this->reviews->decide( $order, $item, $refused );
		// The graphic goes on the unordered clock from the refusal, unless the order still holds it by another line.
		$this->release->refused( $order, $item );
		return null;
	}
}
