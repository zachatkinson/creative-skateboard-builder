<?php
/**
 * GraphicApproval.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewRefusal;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\ReviewState;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Service\GraphicRelease;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeClock;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeGraphicHolds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeQueue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeReviewTold;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryGraphicReviews;
use CreativeBranding\SkateboardBuilder\Tests\Support\KeptGraphics;
use PHPUnit\Framework\TestCase;

/**
 * Spec: Proof, rights, approval and the print file (A3): nothing prints before staff approve it; approval queues the
 * print file; refusal needs one of the shop's reasons and refunds the deck's line first; each line is decided once
 * (D-2206).
 */
final class GraphicApprovalTest extends TestCase {

	private const ORDER = 40;

	private const ITEM = 7;

	private const REASONS = array( 'It uses art you don\'t own.', 'It is too soft.' );

	private const BY_HAND = 'Pay it back by hand.';

	private const FAILED = 'Not refunded: %s';

	private InMemoryGraphicReviews $reviews;

	private FakeQueue $queue;

	private FakeReviewTold $told;

	private GraphicApproval $approval;

	private FakeGraphicHolds $holds;

	protected function setUp(): void {
		$this->reviews = new InMemoryGraphicReviews();
		KeptGraphics::waiting( $this->reviews, self::ORDER, self::ITEM );
		$this->queue    = new FakeQueue();
		$this->told     = new FakeReviewTold();
		$this->holds    = new FakeGraphicHolds();
		$this->approval = new GraphicApproval( $this->reviews, new FakeClock(), $this->queue, new GraphicRelease( $this->reviews, $this->holds, new FakeClock() ), $this->reviews, $this->told, $this->reviews, $this->reviews, $this->reviews );
	}

	public function test_approval_is_kept_with_who_and_when_and_queues_the_print_file_once(): void {
		self::assertSame( 'cbuild_make_print_file', GraphicApproval::PRINT_JOB );
		self::assertNull( $this->approval->approve( self::ORDER, self::ITEM, 3 ) );
		self::assertSame(
			array(
				'state'    => 'approved',
				'reason'   => '',
				'by'       => 3,
				'at'       => '2027-01-15 08:00:00',
				'refunded' => true,
				'by_hand'  => false,
			),
			$this->review()->toArray()
		);
		self::assertSame(
			array(
				array(
					'cbuild_make_print_file',
					array(
						'order' => self::ORDER,
						'item'  => self::ITEM,
					),
				),
			),
			$this->queue->distinct
		);
		self::assertSame( ReviewRefusal::Decided, $this->approval->approve( self::ORDER, self::ITEM, 3 ), 'once' );
		self::assertSame( ReviewRefusal::Decided, $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 3, self::BY_HAND, self::FAILED ) );
		self::assertSame( array(), $this->reviews->refunds );
	}

	// The release audit's P-9 (D-2837): the notes and the emails' actions were the order screen's handler's, so a
	// decision taken through the approval by any other caller told nobody. The approval says each one it takes, once.
	public function test_each_decision_taken_is_said_once_and_one_not_taken_never(): void {
		self::assertNull( $this->approval->approve( self::ORDER, self::ITEM, 3 ) );
		self::assertSame( array( array( 'approved', self::ORDER, self::ITEM ) ), $this->told->said );
		self::assertSame( ReviewRefusal::Decided, $this->approval->approve( self::ORDER, self::ITEM, 3 ) );
		self::assertSame( ReviewRefusal::Decided, $this->approval->refuse( self::ORDER, self::ITEM, 'Too small', array( 'Too small' ), 3, 'by hand', 'failed %s' ) );
		self::assertNull( $this->approval->again( self::ORDER, self::ITEM ) );
		self::assertSame( ReviewRefusal::Missing, $this->approval->approve( self::ORDER, 99, 3 ) );
		self::assertCount( 1, $this->told->said, 'a decision refused, a line missing and a file made again say nothing' );
	}

	public function test_a_refusal_is_said_with_its_reason_and_whether_the_line_was_refunded(): void {
		self::assertNull( $this->approval->refuse( self::ORDER, self::ITEM, 'Too small', array( 'Too small' ), 3, 'by hand', 'failed %s' ) );
		self::assertSame( array( array( 'refused', self::ORDER, self::ITEM, 'Too small', true ) ), $this->told->said );
		$this->told->said                                             = array();
		$this->reviews->orders[ self::ORDER ][ self::ITEM ]['review'] = Review::pending();
		$this->reviews->paid = false;
		self::assertNull( $this->approval->refuse( self::ORDER, self::ITEM, 'Too small', array( 'Too small' ), 3, 'by hand', 'failed %s' ) );
		self::assertSame( array( array( 'refused', self::ORDER, self::ITEM, 'Too small', false ) ), $this->told->said, 'nothing was taken on an order not paid' );
	}

	public function test_a_line_the_order_has_not_is_missing(): void {
		self::assertSame( ReviewRefusal::Missing, $this->approval->approve( self::ORDER, 8, 3 ) );
		self::assertSame( ReviewRefusal::Missing, $this->approval->approve( 41, self::ITEM, 3 ) );
		self::assertSame( ReviewRefusal::Missing, $this->approval->refuse( self::ORDER, 8, self::REASONS[0], self::REASONS, 3, self::BY_HAND, self::FAILED ) );
		self::assertSame( ReviewRefusal::Missing, $this->approval->again( self::ORDER, 8 ) );
		self::assertSame( array(), $this->reviews->locks, 'nothing held for a line the order has not' );
		self::assertSame( array(), $this->queue->distinct );
	}

	public function test_refusal_refunds_the_line_then_keeps_the_reason(): void {
		self::assertNull( $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[1], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		self::assertSame( array( array( self::ORDER, self::ITEM, self::REASONS[1], self::BY_HAND ) ), $this->reviews->refunds, 'with the note for staff where it goes by hand' );
		self::assertSame( ReviewState::Refused, $this->review()->state );
		self::assertSame( self::REASONS[1], $this->review()->reason );
		self::assertSame( 4, $this->review()->by );
		self::assertSame( array(), $this->queue->distinct, 'nothing prints' );
		self::assertSame( array( array( 'release', 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa', self::ORDER, ( new FakeClock() )->timestamp() ) ), $this->holds->calls, 'its graphic let go at the refusal (D-2496)' );
		self::assertSame( ReviewRefusal::Decided, $this->approval->approve( self::ORDER, self::ITEM, 3 ) );
		self::assertSame( ReviewRefusal::NotApproved, $this->approval->again( self::ORDER, self::ITEM ) );
	}

	// Cowork's 1.12.0 review, #386 (D-3844): a deck refused on an order not paid comes off the order's total; a paid one
	// is refunded and stays. An approval built by an earlier release's container, without the take-off, takes nothing off.
	public function test_a_refusal_on_an_order_not_paid_takes_the_deck_off_and_a_paid_one_does_not(): void {
		$approval = $this->approval->withTakeOff( $this->reviews );
		foreach ( array( 'an order not paid' => array( false, array( array( self::ORDER, self::ITEM ) ) ), 'a paid order' => array( true, array() ) ) as $case => [ $paid, $off ] ) {
			$this->reviews->takenOff                                      = array();
			$this->reviews->orders[ self::ORDER ][ self::ITEM ]['review'] = Review::pending();
			$this->reviews->paid                                          = $paid;
			self::assertNull( $approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ), $case );
			self::assertSame( $off, $this->reviews->takenOff, $case );
		}
		$this->reviews->takenOff                                      = array();
		$this->reviews->orders[ self::ORDER ][ self::ITEM ]['review'] = Review::pending();
		$this->reviews->paid                                          = false;
		self::assertNull( $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		self::assertSame( array(), $this->reviews->takenOff, 'without it, as 1.12.0' );
	}

	// Cowork's 1.10.0 review, F2 (#345, D-3251): a refused deck is never printed, so each refusal puts its blank back,
	// once the refusal is kept, whether the gateway refunds, the shop pays back by hand or the order isn't paid; a
	// refusal not taken puts nothing back. An approval built by an earlier release's container, without the stock,
	// restocks nothing, as 1.10.0's did.
	public function test_each_refusal_kept_puts_the_blank_deck_back_and_one_not_taken_nothing(): void {
		$approval = $this->approval->withStock( $this->reviews );
		foreach ( array( 'the gateway refunds' => array( true, true ), 'paid back by hand' => array( true, false ), 'an order not paid' => array( false, false ) ) as $case => [ $paid, $sends ] ) {
			$this->reviews->restocked                                     = array();
			$this->reviews->orders[ self::ORDER ][ self::ITEM ]['review'] = Review::pending();
			$this->reviews->paid                                          = $paid;
			$this->reviews->sends                                         = $sends;
			self::assertNull( $approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ), $case );
			self::assertSame( array( array( self::ORDER, self::ITEM ) ), $this->reviews->restocked, $case );
		}
		$this->reviews->restocked = array();
		self::assertSame( ReviewRefusal::Decided, $approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		$this->reviews->orders[ self::ORDER ][ self::ITEM ]['review'] = Review::pending();
		self::assertSame( ReviewRefusal::NoReason, $approval->refuse( self::ORDER, self::ITEM, 'Another reason', self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		$this->reviews->paid      = true;
		$this->reviews->sends     = true;
		$this->reviews->refunding = false;
		self::assertSame( ReviewRefusal::NotRefunded, $approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		self::assertSame( array(), $this->reviews->restocked, 'a refusal not taken puts nothing back' );
		$this->reviews->refunding = true;
		self::assertNull( $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		self::assertSame( array(), $this->reviews->restocked, 'without the stock, as an earlier release\'s container builds it' );
	}

	public function test_a_refusal_needs_one_of_the_shops_reasons(): void {
		foreach ( array( '', 'Another reason', 'it is too soft.' ) as $reason ) {
			self::assertSame( ReviewRefusal::NoReason, $this->approval->refuse( self::ORDER, self::ITEM, $reason, self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		}
		self::assertSame( array(), $this->reviews->refunds );
		self::assertFalse( $this->review()->decided() );
		self::assertSame( array(), $this->holds->calls, 'nothing let go' );
	}

	public function test_a_line_woocommerce_does_not_refund_stays_waiting(): void {
		$this->reviews->refunding = false;
		self::assertSame( ReviewRefusal::NotRefunded, $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		// A4's audit, F5 (D-2693): what the gateway said is noted for staff, as the refusal's words send them there.
		self::assertSame( array( array( self::ORDER, 'Not refunded: The gateway refused.', false ) ), $this->reviews->notes );
		self::assertSame( array(), $this->reviews->locked, 'the line let go' );
		self::assertFalse( $this->review()->decided() );
		self::assertSame( array(), $this->holds->calls, 'still held while it waits' );
		$this->reviews->refunding = true;
		self::assertNull( $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ), 'and may be refused again' );
	}

	public function test_a_refusal_already_under_way_on_the_line_refunds_nothing_more(): void {
		// A4's audit, F2 (D-2691): a second request while the first refunds, as a double click sends.
		$this->reviews->locked[ self::ORDER . ':' . self::ITEM ] = true;
		self::assertSame( ReviewRefusal::Busy, $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		self::assertSame( array(), $this->reviews->refunds );
		self::assertFalse( $this->review()->decided() );
		unset( $this->reviews->locked[ self::ORDER . ':' . self::ITEM ] );
		self::assertNull( $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		self::assertSame( array(), $this->reviews->locked, 'let go after' );
		self::assertSame( array( 'lock', 'lock', 'unlock' ), $this->reviews->locks, 'the busy one let nothing go' );
	}

	// The milestone's mutation run (D-2950): the line is read again once it is held, and one deleted between the two
	// reads, as a refund of the whole order by another request removes it, is missing: nothing is refunded for it and
	// the lock is let go.
	public function test_a_line_deleted_while_its_refusal_waited_for_the_lock_is_missing(): void {
		$this->reviews->leaves = self::ORDER . ':' . self::ITEM;
		self::assertSame( ReviewRefusal::Missing, $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		self::assertSame( array(), $this->reviews->refunds );
		self::assertSame( array( 'lock', 'unlock' ), $this->reviews->locks );
		self::assertSame( array(), $this->reviews->locked );
	}

	// The milestone's mutation run on the merged tip: the approval reads the line again once it is held too (D-2830),
	// and one deleted between the two reads is missing: nothing is decided, queued or said, and the lock is let go.
	public function test_a_line_deleted_while_its_approval_waited_for_the_lock_is_missing(): void {
		$this->reviews->leaves = self::ORDER . ':' . self::ITEM;
		self::assertSame( ReviewRefusal::Missing, $this->approval->approve( self::ORDER, self::ITEM, 3 ) );
		self::assertSame( array(), $this->queue->distinct );
		self::assertSame( array( 'lock', 'unlock' ), $this->reviews->locks );
		self::assertSame( array(), $this->reviews->locked );
	}

	public function test_an_approval_while_a_refusal_holds_the_line_is_busy_and_queues_nothing(): void {
		// The release audit's SEC-8 (D-2830): Approve sent while a refusal refunds the line decides nothing, sends no
		// email and queues no print file for a deck being refunded.
		$this->reviews->locked[ self::ORDER . ':' . self::ITEM ] = true;
		self::assertSame( ReviewRefusal::Busy, $this->approval->approve( self::ORDER, self::ITEM, 3 ) );
		self::assertFalse( $this->review()->decided() );
		self::assertSame( array(), $this->queue->distinct );
		unset( $this->reviews->locked[ self::ORDER . ':' . self::ITEM ] );
		self::assertNull( $this->approval->approve( self::ORDER, self::ITEM, 3 ) );
		self::assertSame( array(), $this->reviews->locked, 'let go after' );
		self::assertSame( array( 'lock', 'lock', 'unlock' ), $this->reviews->locks, 'the busy one let nothing go' );
	}

	public function test_a_refusal_on_an_order_not_paid_refunds_nothing(): void {
		// A4's audit, F3 (D-2692): nothing was taken, so nothing is refunded; the refusal is kept and says so.
		$this->reviews->paid = false;
		self::assertNull( $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		self::assertSame( array(), $this->reviews->refunds );
		self::assertSame( ReviewState::Refused, $this->review()->state );
		self::assertFalse( $this->review()->refunded );
		self::assertCount( 1, $this->holds->calls, 'let go as any refusal' );
	}

	public function test_a_refusal_whose_refund_the_payment_method_cant_send_is_kept_as_paid_back_by_hand(): void {
		// Walkthrough D-7 (D-2826): staff pay a cheque's deck back. From 1.11.0 no refund is recorded at the refusal, so
		// WooCommerce's row and its email wait for the money; staff are told to mark it paid back (#330, D-3176).
		$this->reviews->sends = false;
		self::assertNull( $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		self::assertSame( array(), $this->reviews->refunds, 'no refund recorded while nothing has moved' );
		self::assertSame( array( true, true ), array( $this->review()->refunded, $this->review()->byHand ) );
		self::assertSame( array( array( self::ORDER, self::BY_HAND, false ) ), $this->reviews->notes, 'staff are told, and not the shopper' );
	}

	public function test_a_refusal_whose_refund_the_payment_method_sends_is_not_by_hand(): void {
		self::assertNull( $this->approval->refuse( self::ORDER, self::ITEM, self::REASONS[0], self::REASONS, 4, self::BY_HAND, self::FAILED ) );
		self::assertSame( array( true, false ), array( $this->review()->refunded, $this->review()->byHand ) );
		self::assertCount( 1, $this->reviews->refunds, 'the refund is sent at the refusal, as before (D-3176)' );
		self::assertSame( array(), $this->reviews->notes );
	}

	public function test_how_a_refusal_would_pay_the_deck_back_is_asked_before_it(): void {
		// D-3161: the refusal button says it before the press, as the refusal decides it.
		self::assertSame( array( true, false ), $this->approval->payBack( self::ORDER, self::ITEM ), 'the gateway sends it' );
		$this->reviews->sends = false;
		self::assertSame( array( true, true ), $this->approval->payBack( self::ORDER, self::ITEM ), 'paid back by hand' );
		$this->reviews->paid = false;
		self::assertSame( array( false, false ), $this->approval->payBack( self::ORDER, self::ITEM ), 'nothing taken, nothing to pay back' );
		self::assertSame( Review::pending()->toArray(), $this->review()->toArray(), 'asking decides nothing' );
		self::assertSame( array(), $this->reviews->refunds );
	}

	public function test_an_order_that_ended_is_not_approved_for_print(): void {
		// A4's audit, F3 (D-2692): a cancelled, failed or refunded order let go of its graphic; nothing prints.
		$this->reviews->ended = true;
		self::assertSame( ReviewRefusal::Ended, $this->approval->approve( self::ORDER, self::ITEM, 3 ) );
		self::assertSame( array(), $this->queue->distinct );
		self::assertFalse( $this->review()->decided() );
		self::assertSame( array( 'cbuild_graphic_review_busy', 'cbuild_graphic_review_ended' ), array( ReviewRefusal::Busy->value, ReviewRefusal::Ended->value ) );
	}

	public function test_an_approved_lines_print_file_may_be_made_again_and_a_waiting_ones_not(): void {
		self::assertSame( ReviewRefusal::NotApproved, $this->approval->again( self::ORDER, self::ITEM ) );
		self::assertSame( array(), $this->queue->distinct );
		$this->approval->approve( self::ORDER, self::ITEM, 3 );
		$this->queue->distinct = array();
		self::assertNull( $this->approval->again( self::ORDER, self::ITEM ) );
		self::assertSame(
			array(
				array(
					'cbuild_make_print_file',
					array(
						'order' => self::ORDER,
						'item'  => self::ITEM,
					),
				),
			),
			$this->queue->distinct
		);
	}

	/**
	 * The line's review as it stands.
	 */
	private function review(): Review {
		return $this->reviews->orders[ self::ORDER ][ self::ITEM ]['review'];
	}
}
