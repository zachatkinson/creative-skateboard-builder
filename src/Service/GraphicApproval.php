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
use CreativeBranding\SkateboardBuilder\Port\LineRefunds;
use CreativeBranding\SkateboardBuilder\Port\LineStock;
use CreativeBranding\SkateboardBuilder\Port\OrderNotes;
use CreativeBranding\SkateboardBuilder\Port\OrderStanding;
use CreativeBranding\SkateboardBuilder\Port\Queue;
use CreativeBranding\SkateboardBuilder\Port\ReviewLocks;
use CreativeBranding\SkateboardBuilder\Port\ReviewTold;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nothing prints before staff approve it (spec: Proof, rights, approval and the print file (A3); D-2206). Approval
 * queues the print file; refusal refunds the deck's line first, and a line WooCommerce does not refund stays waiting.
 * From 1.11.0 a refusal puts the blank deck back in stock (D-3251), and one whose refund the payment method can't send
 * records none until staff mark it paid back (`GraphicPayBack`, D-3176).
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
	 * @param ReviewLocks    $locks   One decision on a line at a time (D-2691, D-2830).
	 * @param ReviewTold     $told    Says each decision taken: the order's notes and the emails' actions (P-9, D-2837).
	 * @param OrderStanding  $orders  Whether the order is paid, or ended (D-2692, D-3021).
	 * @param LineRefunds    $refunds Refunds a refused line (D-2497, D-3021).
	 * @param OrderNotes     $notes   The order's notes, for a refund that failed (D-2693, D-3021).
	 */
	public function __construct( private GraphicReviews $reviews, private Clock $clock, private Queue $queue, private GraphicRelease $release, private ReviewLocks $locks, private ReviewTold $told, private OrderStanding $orders, private LineRefunds $refunds, private OrderNotes $notes ) {}

	/**
	 * Puts a refused line's blank deck back in stock, from 1.11.0, given by the container through `withStock()`
	 * (D-3251). Without it a refusal restocks nothing, as 1.10.0's did.
	 *
	 * @var LineStock|null
	 */
	private ?LineStock $stock = null;

	/**
	 * This approval, with each refusal putting the line's blank deck back in stock (Cowork's 1.10.0 review, F2, #345,
	 * D-3251).
	 *
	 * @since 1.11.0
	 *
	 * @param LineStock $stock Puts a line's stock back.
	 */
	public function withStock( LineStock $stock ): self {
		$approval        = clone $this;
		$approval->stock = $stock;
		return $approval;
	}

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
		if ( null === ( $this->reviews->lines( $order )[ $item ] ?? null ) ) {
			return ReviewRefusal::Missing;
		}
		// Under the line's hold, as a refusal is, so an approval and a refusal at once don't both decide it (D-2830).
		$refusal = $this->held( $order, $item, fn (): ?ReviewRefusal => $this->approved( $order, $item, $by ) );
		if ( null === $refusal ) {
			// Said here, once the hold is let go, so every caller leaves the note and sends the email (P-9, D-2837).
			$this->told->approved( $order, $item );
		}
		return $refusal;
	}

	/**
	 * Approve a line held for it, read again now it is held.
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 * @param int $by    Who approves it.
	 */
	private function approved( int $order, int $item, int $by ): ?ReviewRefusal {
		$found = $this->reviews->lines( $order )[ $item ] ?? null;
		if ( null === $found ) {
			return ReviewRefusal::Missing;
		}
		if ( $this->orders->ended( $order ) ) {
			return ReviewRefusal::Ended;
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
	 * Refuse a line's graphic for one of the shop's reasons, refunding the line where the order is paid; or say why not.
	 *
	 * @since 1.10.0
	 *
	 * @param int          $order   The order's ID.
	 * @param int          $item    The line's ID.
	 * @param string       $reason  The reason chosen.
	 * @param list<string> $reasons The shop's reasons, as offered.
	 * @param int          $by      Who refuses it.
	 * @param string       $byHand  The note for staff where the payment's gateway can't send the refund (D-2509): from
	 *                              1.11.0 no refund is recorded then, until staff mark it paid back (D-3176).
	 * @param string       $failed  The note for staff where WooCommerce didn't refund it: `%s` is what it said (D-2693).
	 */
	public function refuse( int $order, int $item, string $reason, array $reasons, int $by, string $byHand, string $failed ): ?ReviewRefusal {
		if ( null === ( $this->reviews->lines( $order )[ $item ] ?? null ) ) {
			return ReviewRefusal::Missing;
		}
		// One decision on a line at a time, so two requests at once refund it once (A4's audit, F2, D-2691, D-2830).
		$refusal = $this->held( $order, $item, fn (): ?ReviewRefusal => $this->refused( $order, $item, $reason, $reasons, $by, $byHand, $failed ) );
		if ( null === $refusal ) {
			// Said as an approval is, once the hold is let go (P-9, D-2837).
			$this->told->refused( $order, $item, $reason, $this->refunded( $order, $item ) );
		}
		return $refusal;
	}

	/**
	 * How a refusal of the line would pay the deck back, were it refused now: whether the order is paid, since nothing
	 * was taken on one that isn't and nothing is refunded (A4's audit, F3, D-2692); and whether the refund would be
	 * recorded but not sent, as the payment method can't send it, so staff pay it back (D-7, D-2826). The refusal
	 * button says which before the press (D-3161).
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 * @return array{0: bool, 1: bool} Whether it is paid, and whether its refund would be paid back by hand.
	 */
	public function payBack( int $order, int $item ): array {
		$paid = $this->orders->paid( $order );
		return array( $paid, $paid && $this->refunds->byHand( $order, $item ) );
	}

	/**
	 * Whether a refused line was refunded: unless the order wasn't paid, when nothing was taken (A4's audit, F3,
	 * D-2692). Read from the line as kept, since a refund may have changed whether the order reads as paid.
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	private function refunded( int $order, int $item ): bool {
		$line = $this->reviews->lines( $order )[ $item ] ?? null;
		return null === $line || $line['review']->refunded;
	}

	/**
	 * Take a decision with the line held, and let go of it after: Busy where another request holds it.
	 *
	 * @param int                        $order  The order's ID.
	 * @param int                        $item   The line's ID.
	 * @param callable(): ?ReviewRefusal $decide The decision.
	 */
	private function held( int $order, int $item, callable $decide ): ?ReviewRefusal {
		if ( ! $this->locks->lock( $order, $item, $this->clock->now()->getTimestamp() ) ) {
			return ReviewRefusal::Busy;
		}
		try {
			return $decide();
		} finally {
			$this->locks->unlock( $order, $item );
		}
	}

	/**
	 * Refuse a line held for it, read again now it is held.
	 *
	 * @param int          $order   The order's ID.
	 * @param int          $item    The line's ID.
	 * @param string       $reason  The reason chosen.
	 * @param list<string> $reasons The shop's reasons, as offered.
	 * @param int          $by      Who refuses it.
	 * @param string       $byHand  The note where the gateway can't send the refund.
	 * @param string       $failed  The note where WooCommerce didn't refund it.
	 */
	private function refused( int $order, int $item, string $reason, array $reasons, int $by, string $byHand, string $failed ): ?ReviewRefusal {
		$found = $this->reviews->lines( $order )[ $item ] ?? null;
		if ( null === $found ) {
			return ReviewRefusal::Missing;
		}
		[ $paid, $byHandRefund ] = $this->payBack( $order, $item );
		$refused                 = in_array( $reason, $reasons, true ) ? $found['review']->refuse( $reason, $by, $this->clock->now(), $paid, $byHandRefund ) : null;
		if ( null === $refused ) {
			return $found['review']->decided() ? ReviewRefusal::Decided : ReviewRefusal::NoReason;
		}
		// Where the payment method can't send it, no refund is recorded now: staff pay the shopper back, then mark it,
		// and WooCommerce's refund is recorded then, so its row and its email follow the money (#330, D-3176).
		$failure = $paid && ! $byHandRefund ? $this->refunds->refund( $order, $item, $reason, $byHand ) : null;
		if ( null !== $failure ) {
			// What WooCommerce or the gateway said, for staff, whom the refusal's words send to the notes (F5, D-2693).
			$this->notes->note( $order, sprintf( $failed, $failure ), false );
			return ReviewRefusal::NotRefunded;
		}
		$this->reviews->decide( $order, $item, $refused );
		if ( $byHandRefund ) {
			// Staff are told to pay it back and mark it, in the box's words (D-3252).
			$this->notes->note( $order, $byHand, false );
		}
		// Nothing printed, so the blank goes back on the shelf, whoever pays it back and whether or not the order is paid
		// (D-3251): what the order took of the line, once.
		$this->stock?->restock( $order, $item );
		// The graphic goes on the unordered clock from the refusal, unless the order still holds it by another line.
		$this->release->refused( $order, $item );
		return null;
	}
}
