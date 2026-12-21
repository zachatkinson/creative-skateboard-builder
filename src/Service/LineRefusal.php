<?php
/**
 * What a refusal of a line's graphic does once staff have decided it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\LineRefunds;
use CreativeBranding\SkateboardBuilder\Port\LineStock;
use CreativeBranding\SkateboardBuilder\Port\LineTakeOff;
use CreativeBranding\SkateboardBuilder\Port\OrderNotes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A refusal's effects, in order: the line refunded first, or staff told to pay it back by hand (D-3176, D-3252); then
 * the refusal kept, the blank deck put back in stock (D-3251), the graphic let go on the unordered clock (D-2496), and
 * from 1.13.0 a deck on an order not paid taken off its total (D-3844, D-3871).
 * A refund that fails keeps nothing, so the line still waits (D-2693). `GraphicApproval` decides the line under its
 * hold and says the decision; each milestone's new effect had made it grow by a collaborator (the 1.11.0 audit's
 * ALL-C-4, D-3333). A class of its own, as `GraphicApproval` is 1.10.0's (D-1351).
 *
 * @since 1.11.0
 */
final readonly class LineRefusal {

	/**
	 * Constructor.
	 *
	 * @since 1.11.0
	 *
	 * @param GraphicReviews   $reviews The orders' graphics, where the refusal is kept.
	 * @param LineRefunds      $refunds Refunds a refused line (D-2497).
	 * @param OrderNotes       $notes   The order's notes, for staff.
	 * @param GraphicRelease   $release Lets a refused line's graphic go (D-2496).
	 * @param LineStock|null   $stock   Puts the line's blank deck back in stock; none restocks nothing, as 1.10.0 did.
	 * @param LineTakeOff|null $off     @since 1.13.0. Takes a deck refused on an order not paid off the order's total
	 *                                  (#386, D-3844, D-3871); none takes nothing off, as 1.12.0's approval builds it.
	 */
	public function __construct( private GraphicReviews $reviews, private LineRefunds $refunds, private OrderNotes $notes, private GraphicRelease $release, private ?LineStock $stock = null, private ?LineTakeOff $off = null ) {}

	/**
	 * Carry out a refusal staff decided, held for it: NotRefunded where WooCommerce did not refund the line, when
	 * nothing is kept; else null.
	 *
	 * @since 1.11.0
	 *
	 * @param int                            $order   The order's ID.
	 * @param int                            $item    The line's ID.
	 * @param Review                         $refused The refusal, with whether the order was paid and whether its refund goes by hand.
	 * @param string                         $byHand  The note for staff where the payment method can't send the refund.
	 * @param string                         $failed  The note for staff where WooCommerce didn't refund it: `%s` is what it said.
	 * @param (Closure(string): string)|null $said @since 1.13.0. The note from what WooCommerce said, which may be
	 *                                             nothing, in place of `$failed` (W5-1, D-3871).
	 */
	public function carry( int $order, int $item, Review $refused, string $byHand, string $failed, ?Closure $said = null ): ?ReviewRefusal {
		// Where the payment method can't send it, no refund is recorded now: staff pay the shopper back, then mark it,
		// and WooCommerce's refund is recorded then, so its row and its email follow the money (#330, D-3176).
		$failure = $refused->refunded && ! $refused->byHand ? $this->refunds->refund( $order, $item, $refused->reason, $byHand ) : null;
		if ( null !== $failure ) {
			// What WooCommerce or the gateway said, for staff, whom the refusal's words send to the notes (F5, D-2693).
			$this->notes->note( $order, null === $said ? sprintf( $failed, $failure ) : $said( $failure ), false );
			return ReviewRefusal::NotRefunded;
		}
		$this->reviews->decide( $order, $item, $refused );
		if ( $refused->byHand ) {
			// Staff are told to pay it back and mark it, in the box's words (D-3252).
			$this->notes->note( $order, $byHand, false );
		}
		// Nothing printed, so the blank goes back on the shelf, whoever pays it back and whether or not the order is paid
		// (D-3251): what the order took of the line, once.
		$this->stock?->restock( $order, $item );
		// The graphic goes on the unordered clock from the refusal, unless the order still holds it by another line.
		$this->release->refused( $order, $item );
		// Nothing was taken for a deck on an order not paid, so it and its tax come off the order's total (#386, D-3844),
		// last, as the refusal's own effect (the 1.13.0 release audit's SRV-2, D-3871).
		if ( ! $refused->refunded ) {
			$this->off?->takeOff( $order, $item );
		}
		return null;
	}
}
