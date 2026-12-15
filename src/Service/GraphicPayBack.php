<?php
/**
 * Staff mark a refused graphic's deck paid back by hand.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PaidBack;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PayBackRefusal;
use CreativeBranding\SkateboardBuilder\Port\Clock;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\OrderNotes;
use CreativeBranding\SkateboardBuilder\Port\PaidBackLines;
use CreativeBranding\SkateboardBuilder\Port\ReviewLocks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the payment method can't send a refund, a refusal records none: WooCommerce's refund row and its "partially
 * refunded" email would say money moved that hasn't (#330). Staff pay the shopper back themselves, then mark it, and
 * the refund is recorded then, so the row and the email follow the money, and the box and the ticket say when it was
 * paid back (#331; Zach, D-3176). A refund of the line made another way, on the order screen or through the REST API,
 * marks it too. Each line is marked once (D-3252).
 *
 * @since 1.11.0
 */
final class GraphicPayBack {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param GraphicReviews $reviews The orders' graphics and their reviews.
	 * @param PaidBackLines  $lines   The lines' marks, and the refund recorded with one.
	 * @param ReviewLocks    $locks   One decision or mark on a line at a time (D-2830).
	 * @param Clock          $clock   The time.
	 * @param OrderNotes     $notes   The order's notes for staff.
	 */
	public function __construct( private GraphicReviews $reviews, private PaidBackLines $lines, private ReviewLocks $locks, private Clock $clock, private OrderNotes $notes ) {}

	/**
	 * Mark a line paid back by hand, recording its refund; or say why not.
	 *
	 * @since 1.11.0
	 *
	 * @param int                     $order     The order's ID.
	 * @param int                     $item      The line's ID.
	 * @param int                     $by        Who marks it.
	 * @param bool                    $confirmed Whether staff confirmed they paid the shopper back: a mark needs it, as WooCommerce's own
	 *                                           refund asks before it records one (D-3295); the rule here, not in the form's handler,
	 *                                           from the 1.11.0 release audit (A-8, D-3548).
	 * @param string                  $note      The note for staff once it is marked.
	 * @param Closure(string): string $failed The note for staff where WooCommerce didn't record the refund, from what it
	 *                                        said, which may be empty (the 1.11.0 release audit's A-11, D-3551).
	 */
	public function mark( int $order, int $item, int $by, bool $confirmed, string $note, Closure $failed ): ?PayBackRefusal {
		if ( ! $confirmed ) {
			return PayBackRefusal::Unconfirmed;
		}
		if ( null === ( $this->reviews->lines( $order )[ $item ] ?? null ) ) {
			return PayBackRefusal::Missing;
		}
		// Under the line's hold, so a double press records the refund once.
		return ReviewHold::during( $this->locks, $this->clock, $order, $item, fn (): ?PayBackRefusal => $this->marked( $order, $item, $by, $note, $failed ), PayBackRefusal::Busy );
	}

	/**
	 * A refund of an order's lines made another way than the mark: each line it left nothing to refund of, that the
	 * shop was to pay back by hand, is marked paid back then, so the box and the ticket stop asking for it.
	 *
	 * @since 1.11.0
	 *
	 * @param int $order  The order's ID.
	 * @param int $refund The refund's ID.
	 * @param int $by     Who made it, or 0.
	 */
	public function settled( int $order, int $refund, int $by ): void {
		$items = $this->lines->settled( $order, $refund );
		// The order's lines read once for every line the refund settles, and not at all where it settles none (the 1.11.0
		// release audit's A-9, D-3549).
		$lines = array() === $items ? array() : $this->reviews->lines( $order );
		foreach ( $items as $item ) {
			$found = $lines[ $item ] ?? null;
			if ( null !== $found && PaidBack::owed( $found['review'], $this->lines->paidBack( $order, $item ) ) ) {
				$this->lines->keep( $order, $item, new PaidBack( $by, $this->clock->now() ) );
			}
		}
	}

	/**
	 * Mark a line held for it, read again now it is held.
	 *
	 * @param int                     $order  The order's ID.
	 * @param int                     $item   The line's ID.
	 * @param int                     $by     Who marks it.
	 * @param string                  $note   The note once marked.
	 * @param Closure(string): string $failed The note where the refund wasn't recorded, from what WooCommerce said.
	 */
	private function marked( int $order, int $item, int $by, string $note, Closure $failed ): ?PayBackRefusal {
		$found = $this->reviews->lines( $order )[ $item ] ?? null;
		if ( null === $found ) {
			return PayBackRefusal::Missing;
		}
		$paid = $this->lines->paidBack( $order, $item );
		if ( ! PaidBack::owed( $found['review'], $paid ) ) {
			return null === $paid ? PayBackRefusal::Missing : PayBackRefusal::Paid;
		}
		// Marked before the refund is recorded: WooCommerce sends its refund email as it records it, and the email's deck
		// line reads the mark, so it says the deck is refunded (the pre-audit walkthrough's defect 5, D-3290).
		$this->lines->keep( $order, $item, new PaidBack( $by, $this->clock->now() ) );
		$failure = $this->lines->record( $order, $item, $found['review']->reason );
		if ( null !== $failure ) {
			$this->lines->forget( $order, $item );
			$this->notes->note( $order, $failed( $failure ), false );
			return PayBackRefusal::NotRecorded;
		}
		$this->notes->note( $order, $note, false );
		return null;
	}
}
