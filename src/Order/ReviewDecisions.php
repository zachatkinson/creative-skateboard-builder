<?php
/**
 * A decision on a shopper's graphic: the order's notes for staff, and the action its email is sent on.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Port\OrderNotes;
use CreativeBranding\SkateboardBuilder\Port\ReviewTold;
use CreativeBranding\SkateboardBuilder\Service\ReviewLine;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use CreativeBranding\SkateboardBuilder\Words\TakenOffWords;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What `GraphicReviewActions` did once the box's decision was taken, moved behind the approval itself, so every
 * caller of `Service\GraphicApproval` leaves the notes and sends the emails (the release audit's P-9, D-2837).
 *
 * @since 1.10.0
 */
final class ReviewDecisions implements ReviewTold {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicReviews $reviews The orders' graphics, for how a refused line's refund went.
	 * @param OrderNotes     $notes   The orders' notes.
	 */
	public function __construct( private GraphicReviews $reviews, private OrderNotes $notes ) {}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The deck's line's ID.
	 */
	public function approved( int $order, int $item ): void {
		// On an order not paid, it goes to print once paid, as the shopper's email says (#367, D-3712).
		$found = wc_get_order( $order );
		$this->notes->note( $order, ReviewWords::approved( DeckLineName::of( $order, $item ), ! $found instanceof WC_Order || $found->is_paid() ), false );
		/**
		 * Fires once a shopper's own graphic is approved for print, before its print file is made.
		 *
		 * @since 1.10.0
		 *
		 * @param int $order The order's ID.
		 * @param int $item  The deck's line's ID.
		 */
		do_action( 'cbuild_graphic_approved', $order, $item );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order    The order's ID.
	 * @param int    $item     The deck's line's ID.
	 * @param string $reason   The reason as kept.
	 * @param bool   $refunded Whether the line was refunded.
	 */
	public function refused( int $order, int $item, string $reason, bool $refunded ): void {
		// Whether the shop pays the refund back by hand, read from the line as kept (D-2826).
		$review = ReviewLine::of( $this->reviews, $order, $item )['review'] ?? null;
		$this->notes->note( $order, ReviewWords::refusedNote( DeckLineName::of( $order, $item ), ReviewWords::told( $reason ), $refunded, $refunded && true === $review?->byHand ), false );
		if ( ! $refunded ) {
			// The deck and its tax are off the order's total by now (#386, D-3844): the note gives the total as it is.
			$found = wc_get_order( $order );
			$this->notes->note( $order, $found instanceof WC_Order ? TakenOffWords::note( $found->get_formatted_order_total() ) : ReviewWords::unpaid(), false );
		}
		/**
		 * Fires once a shopper's own graphic is refused, its deck's line refunded where the order was paid.
		 *
		 * @since 1.10.0
		 *
		 * @param int    $order  The order's ID.
		 * @param int    $item   The deck's line's ID.
		 * @param string $reason The reason as kept: the shop's own words, or the plugin's own in English, which
		 *                       `ReviewWords::told()` puts in the reader's language (D-2694).
		 */
		do_action( 'cbuild_graphic_refused', $order, $item, $reason );
	}
}
