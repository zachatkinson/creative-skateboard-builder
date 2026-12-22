<?php
/**
 * A refusal's refund: through the gateway, by hand, or not at all.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicReviewFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\RefundingGateway;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use WC_Coupon;
use WC_Order;
use WC_Order_Item_Product;

/**
 * Spec: Proof, rights, approval and the print file (A3), staff's review of a shopper's graphic on the order (D-2206):
 * a refusal's refund: through the gateway, by hand, or not at all.
 */
final class GraphicReviewRefundTest extends IntegrationTestCase {

	use GraphicReviewFixture;

	// #330 (Zach, D-3176): where the payment method can't send the refund, the refusal records none, so WooCommerce
	// shows no refund row and sends no "partially refunded" email while no money has moved. Staff are told to pay the
	// shopper back and mark it; the box offers the mark.
	public function test_a_refusal_the_gateway_cannot_refund_records_no_refund_until_marked_then_tells_the_shopper_why(): void {
		$back = $this->sent( 'refuse', 1 );
		// Walkthrough D-7 (D-2826): nothing was paid back, and the notice and the box say so plainly.
		self::assertStringContainsString( GraphicReviewActions::SAID . '=refuse_by_hand', $back );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		self::assertSame( array(), $order->get_refunds(), 'no refund recorded while nothing has moved' );
		self::assertSame( 0.0, (float) $order->get_total_refunded() );
		self::assertSame( array( 'refused', true, true ), array( $this->review()['state'], $this->review()['refunded'], $this->review()['by_hand'] ) );
		self::assertContains( 'The shopper\'s graphic for Deck to print is refused, and the deck is to be paid back by hand. Reason given to the shopper: “The graphic is too low in resolution to print well on the deck.”', $this->notes( false ) );
		self::assertSame( array(), $this->notes( true ), 'the note is staff\'s: the email tells the shopper (D-2510)' );
		$ours = array_values( array_filter( $this->mails(), fn( array $mail ): bool => str_contains( $mail['subject'], 'can\'t print your graphic' ) ) );
		self::assertCount( 1, $ours );
		self::assertSame( 'The shop can\'t print your graphic on order #' . $this->order->get_order_number(), $ours[0]['subject'] );
		self::assertStringContainsString( 'The shop can\'t print your graphic. The graphic is too low in resolution to print well on the deck.', html_entity_decode( $ours[0]['body'], ENT_QUOTES ) );
		// The 1.12.0 diff audit, UX-1 (D-3761): paying back by hand said once, by the deck's line in the order's details.
		self::assertSame( 1, substr_count( html_entity_decode( $ours[0]['body'], ENT_QUOTES ), 'will pay you back for the deck' ) );
		self::assertSame( 1, substr_count( $ours[0]['body'], 'Deck to print' ), 'the deck named once, in the order\'s details (#351, D-3253)' );
		// #346 (D-3254): how to get a deck; an order of the deck alone has no rest to go ahead.
		self::assertStringContainsString( self::NEXT, html_entity_decode( $ours[0]['body'], ENT_QUOTES ) );
		self::assertStringNotContainsString( 'The rest of your order', $ours[0]['body'] );
		self::assertCount( 1, $this->mails(), 'and not WooCommerce\'s refund email: nothing is refunded yet' );
		self::assertSame( 'cbuild_graphic_refused', $this->fired[0][0] ?? null );
		self::assertSame( array(), RefundingGateway::$refunds );
		self::assertFalse( as_has_scheduled_action( GraphicApproval::PRINT_JOB ), 'nothing prints' );
		self::assertContains( self::BY_HAND, $this->notes( false ), 'staff are told to pay it back and mark it' );
		self::assertNotContains( self::BY_HAND, $this->notes( true ), 'the shopper is not' );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertStringContainsString( self::OWED, $box );
		self::assertStringNotContainsString( 'deck refunded', $box );
		self::assertStringContainsString( 'value="paid_back">Mark as paid back</button>', $box, 'the box offers the mark' );
		self::assertStringContainsString( '<form id="cbuild-review-graphic-' . $this->item . '-paid_back" method="post"', $this->forms(), 'its form, outside the order\'s form' );
		// The pre-audit walkthrough's defect 13 (D-3292): the notice and the box's line beneath it each said the refusal's
		// sentence. The line says it, as it stays; the notice says what was done.
		$said = $this->said( 'refuse_by_hand' );
		self::assertStringContainsString( 'Refused. The shopper is emailed why.<', $said );
		self::assertSame( 1, substr_count( $said, 'Nothing was paid back' ), 'the refusal said once' );
		self::assertStringContainsString( self::OWED, $said );
	}

	// #330 and #331 (Zach, D-3176): once staff have paid the shopper back, Mark as paid back records WooCommerce's refund
	// for the deck's line then, never sent through the payment method, so its row and its "partially refunded" email
	// follow the money; the box and the assembly ticket read "Paid back on" with the date. Marked once.
	public function test_marking_a_refusal_paid_back_records_its_refund_then_and_the_box_says_when(): void {
		$this->sent( 'refuse', 1 );
		reset_phpmailer_instance();
		self::assertStringContainsString( GraphicReviewActions::SAID . '=paid_back', $this->sent( 'paid_back' ) );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		self::assertCount( 1, $order->get_refunds() );
		$refund = $order->get_refunds()[0];
		self::assertSame( '80.00', wc_format_decimal( $order->get_total_refunded(), 2 ) );
		self::assertSame( 1, abs( $order->get_qty_refunded_for_item( $this->item ) ) );
		self::assertSame( 'The graphic is too low in resolution to print well on the deck.', $refund->get_reason() );
		self::assertFalse( $refund->get_refunded_payment(), 'recorded, never sent: the shop paid it' );
		$mails = $this->mails();
		self::assertCount( 1, $mails, 'WooCommerce\'s refund email, now the money has moved' );
		self::assertStringContainsString( 'refunded', strtolower( $mails[0]['subject'] ) );
		// The pre-audit walkthrough's defect 5 (D-3290): the refund's email reads the mark, so its deck line says the deck
		// is refunded, not that the shop will pay it back.
		$refunded = html_entity_decode( $mails[0]['body'], ENT_QUOTES );
		self::assertStringContainsString( 'The shop can\'t print it, and has refunded the deck.', $refunded, 'the refund email\'s deck line' );
		self::assertStringNotContainsString( 'will pay you back', $refunded );
		self::assertContains( 'The shopper was paid back for the deck by hand, and its refund is recorded.', $this->notes( false ) );
		$kept = wc_get_order( $this->order->get_id() )?->get_item( $this->item )?->get_meta( '_cbuild_graphic_paid_back', true );
		self::assertIsArray( $kept );
		self::assertSame( get_current_user_id(), $kept['by'] ?? null );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		// The day the mark kept, not the wall clock's after it: a run across midnight read the next day (ALL-L-5).
		$at = Moment::read( $kept['at'] ?? null );
		self::assertNotNull( $at );
		$day = new \WC_DateTime( '@' . $at->getTimestamp() );
		$day->setTimezone( wp_timezone() );
		self::assertStringContainsString( 'Refused. Paid back on ' . wc_format_datetime( $day ) . '.', $box );
		self::assertStringNotContainsString( 'Pay the shopper back yourself', $box );
		self::assertStringNotContainsString( 'value="paid_back"', $box, 'marked once' );
		self::assertStringNotContainsString( '-paid_back"', $this->forms() );
		// The 1.11.0 release audit's A-13 (D-3557): WooCommerce's refund email went, above, and the notice says so.
		self::assertStringContainsString( 'Marked as paid back. The deck\'s refund is recorded in WooCommerce, and the shopper is emailed.', $this->said( 'paid_back' ) );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_payback_paid', $this->sent( 'paid_back' ) );
		self::assertCount( 1, wc_get_order( $this->order->get_id() )?->get_refunds() ?? array(), 'a second press records nothing' );
		self::assertStringContainsString( 'This deck was marked as paid back already. Reload the order to see when.', $this->said( 'cbuild_graphic_payback_paid' ) );
	}

	// The pre-audit walkthrough's defect 16 (D-3295): one press recorded a refund and emailed the shopper. Staff confirm
	// they have paid the shopper back, as WooCommerce's own refund asks before it records one: a box beside the press
	// that the browser requires, and that the server reads too, so a press without it records nothing.
	public function test_the_mark_asks_staff_to_confirm_they_have_paid_the_shopper_back(): void {
		$this->sent( 'refuse', 1 );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		$id  = 'cbuild-review-graphic-' . $this->item . '-paid';
		// Named with its deck by the label and the deck's heading, from the 1.11.0 release audit's U-3 (D-3558).
		self::assertStringContainsString( '<input type="checkbox" id="' . $id . '" aria-labelledby="' . $id . '-label cbuild-review-graphic-' . $this->item . '" form="cbuild-review-graphic-' . $this->item . '-paid_back" name="paid" value="1" required>', $box );
		self::assertStringContainsString( '<label id="' . $id . '-label" for="' . $id . '">I have paid the shopper back for this deck.</label>', $box );
		self::assertLessThan( strpos( $box, 'value="paid_back"' ), strpos( $box, $id ), 'before the press' );
		// The 1.11.0 release audit's A-10 (D-3559): a refund of an amount alone names no line, so it marks nothing, and
		// the box says which refund does.
		self::assertStringContainsString( 'A refund you record yourself marks it only when it refunds the deck\'s line.', $box );
		reset_phpmailer_instance();
		$this->ticked = false;
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_payback_unconfirmed', $this->sent( 'paid_back' ) );
		self::assertSame( array(), wc_get_order( $this->order->get_id() )?->get_refunds(), 'no refund recorded' );
		self::assertSame( array(), $this->mails(), 'and no email' );
		self::assertStringContainsString( 'value="paid_back"', $this->box(), 'still owed' );
		self::assertStringContainsString( 'Tick the box to say you have paid the shopper back, then press Mark as paid back.', $this->said( 'cbuild_graphic_payback_unconfirmed' ) );
		$this->ticked = true;
		self::assertStringContainsString( GraphicReviewActions::SAID . '=paid_back', $this->sent( 'paid_back' ) );
		self::assertCount( 1, wc_get_order( $this->order->get_id() )?->get_refunds() ?? array() );
	}

	// #330's resilience (D-3252): a press needs staff who may edit the order, the line's own nonce and a line the order
	// has that is owed by hand; a refusal the gateway refunded, and one on an order not paid, offer no mark.
	public function test_the_mark_needs_staff_the_lines_own_nonce_and_a_deck_owed_by_hand(): void {
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_payback_missing', $this->sent( 'paid_back' ), 'a deck still waiting is owed nothing' );
		$this->sent( 'refuse', 1 );
		self::assertSame( 403, $this->stopped( 'paid_back', null, 'stale' ) );
		self::assertSame( 403, $this->stopped( 'paid_back', null, wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item + 1 ) ) ), 'another line\'s nonce' );
		$this->signedInAs( 'customer' );
		self::assertSame( 403, $this->stopped( 'paid_back' ) );
		$this->signedInAs( 'shop_manager' );
		self::assertSame( array(), wc_get_order( $this->order->get_id() )?->get_refunds() );
		self::assertSame( '', (string) wc_get_order( $this->order->get_id() )?->get_item( $this->item )?->get_meta( '_cbuild_graphic_paid_back', true ) );
		self::assertStringContainsString( 'This deck isn\'t one the shop pays back by hand. Reload the order to see where it stands.', $this->said( 'cbuild_graphic_payback_missing' ) );
		foreach ( array( 'a gateway that refunds' => array( 'cbuild_refunding', true ), 'an order not paid' => array( 'cheque', false ) ) as $case => [ $gateway, $paid ] ) {
			$this->ordered( $gateway, false, $paid );
			$this->sent( 'refuse', 1 );
			self::assertNotContains( $this->order->get_id(), self::holders(), $case . ': the refusal lets the graphic go' );
			self::assertStringNotContainsString( 'value="paid_back"', $this->box(), $case );
			self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_payback_missing', $this->sent( 'paid_back' ), $case );
		}
	}

	// The plan's resilience risk (D-3252): staff who refund the deck on the order screen, with WooCommerce's own Refund,
	// in place of the mark have paid it back too; the line is marked then, and the box stops asking.
	public function test_a_refund_of_the_deck_made_on_the_order_screen_marks_it_paid_back(): void {
		$this->sent( 'refuse', 1 );
		wc_create_refund(
			array(
				'amount'     => '80.00',
				'order_id'   => $this->order->get_id(),
				'line_items' => array(
					$this->item => array(
						'qty'          => 1,
						'refund_total' => 80,
					),
				),
			)
		);
		self::assertIsArray( wc_get_order( $this->order->get_id() )?->get_item( $this->item )?->get_meta( '_cbuild_graphic_paid_back', true ) );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertStringContainsString( 'Refused. Paid back on ', $box );
		self::assertStringNotContainsString( 'value="paid_back"', $box );
	}

	// The 1.11.0 release audit's G-5: D-3252's Status promises a 1.10.0 refusal by hand, whose refund was recorded at
	// the refusal and which has no mark, is offered the mark, and the press records nothing more and keeps the day.
	// Staged as 1.10.0 left it: the deck's line refunded with 1.11.0's refund hook off, so no mark is kept.
	public function test_a_1_10_0_refusal_by_hand_refunded_then_is_marked_without_a_second_refund(): void {
		$this->sent( 'refuse', 1 );
		remove_all_actions( 'woocommerce_order_refunded' );
		wc_create_refund(
			array(
				'amount'     => '80.00',
				'order_id'   => $this->order->get_id(),
				'line_items' => array(
					$this->item => array(
						'qty'          => 1,
						'refund_total' => 80,
					),
				),
			)
		);
		self::assertSame( '', wc_get_order( $this->order->get_id() )?->get_item( $this->item )?->get_meta( '_cbuild_graphic_paid_back', true ), 'no mark, as 1.10.0 kept none' );
		self::assertStringContainsString( 'value="paid_back"', $this->box(), 'offered the mark' );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=paid_back', $this->sent( 'paid_back' ) );
		self::assertCount( 1, wc_get_order( $this->order->get_id() )?->get_refunds() ?? array(), 'nothing more recorded' );
		$kept = wc_get_order( $this->order->get_id() )?->get_item( $this->item )?->get_meta( '_cbuild_graphic_paid_back', true );
		self::assertIsArray( $kept, 'the day staff say it was paid is kept' );
		self::assertSame( get_current_user_id(), $kept['by'] ?? null );
		self::assertStringContainsString( 'Refused. Paid back on ', html_entity_decode( $this->box(), ENT_QUOTES ) );
	}

	// The release walkthrough's note 2 (D-3161): staff's refusal button says what pressing it does, in the words the box
	// says once it is done: the refund where the gateway sends it, the shop paying back by hand where it can't, and no
	// refund at all on an order not paid.
	public function test_the_refusal_button_says_how_the_deck_is_paid_back(): void {
		$button = fn(): string => (string) preg_replace( '/.*value="refuse">([^<]*)<\/button>.*/s', '$1', html_entity_decode( $this->box(), ENT_QUOTES ) );
		self::assertSame( 'Refuse; pay the shopper back by hand', $button(), 'a paid cheque order, whose gateway sends no refunds' );
		$this->ordered( 'cbuild_refunding' );
		self::assertSame( 'Refuse and refund the deck', $button(), 'a gateway that refunds' );
		$this->ordered( 'cheque', false, false );
		self::assertSame( 'Refuse; nothing to refund, as the order isn\'t paid', $button(), 'an order not paid' );
	}

	public function test_a_refusal_refunds_through_a_gateway_that_refunds(): void {
		$this->ordered( 'cbuild_refunding' );
		$this->sent( 'refuse', 0 );
		self::assertSame( array( array( $this->order->get_id(), '80.00', 'The graphic uses art you don\'t own or have permission to print.' ) ), RefundingGateway::$refunds );
		self::assertSame( array( 'refused', true, false ), array( $this->review()['state'], $this->review()['refunded'], $this->review()['by_hand'] ) );
		self::assertNotContains( self::BY_HAND, $this->notes( false ), 'the gateway sent it' );
		self::assertStringContainsString( 'Refused, and the deck refunded.', html_entity_decode( $this->box(), ENT_QUOTES ) );
	}

	// From 1.11.0 the same refund is made at the refusal where the gateway sends it, and when staff mark a refusal paid
	// back by hand (D-3252): both through Adapter\LineRefund.
	public function test_a_refusal_refunds_the_decks_line_and_its_tax_and_nothing_else(): void {
		$rate = $this->taxed();
		foreach ( array( 'cbuild_refunding' => 'through the gateway, at the refusal', 'cheque' => 'by hand, when marked paid back' ) as $gateway => $case ) {
			$this->ordered( $gateway, true );
			self::assertSame( '143.00', wc_format_decimal( $this->order->get_total(), 2 ), '80 and 40 and 10 shipping, each with 10 % tax' );
			$this->refused( $gateway );
			$order = wc_get_order( $this->order->get_id() );
			self::assertInstanceOf( WC_Order::class, $order );
			self::assertSame( '88.00', wc_format_decimal( $order->get_total_refunded(), 2 ), $case . ': the deck and its tax' );
			self::assertSame( '80.00', wc_format_decimal( $order->get_total_refunded_for_item( $this->item ), 2 ), $case );
			self::assertSame( '8.00', wc_format_decimal( $order->get_tax_refunded_for_item( $this->item, $rate ), 2 ), $case );
			foreach ( $order->get_items( array( 'line_item', 'shipping' ) ) as $id => $line ) {
				if ( $id !== $this->item ) {
					self::assertSame( 0.0, (float) $order->get_total_refunded_for_item( $id, $line->get_type() ), $case . ': ' . $line->get_name() . ' is not refunded' );
				}
			}
			self::assertNotSame( 'refunded', $order->get_status(), $case . ': the order goes on' );
		}
	}

	// D-2497: a deck partly refunded before, with some of its tax and marked returned, is refunded the rest of its
	// total and of its tax, and counted returned once; from 1.11.0, by hand, when staff mark it paid back (D-3252).
	public function test_a_refusal_after_a_part_refund_refunds_the_rest_of_the_line(): void {
		$rate = $this->taxed();
		$this->ordered( 'cheque', true );
		wc_create_refund(
			array(
				'amount'     => '22.00',
				'order_id'   => $this->order->get_id(),
				'line_items' => array(
					$this->item => array(
						'qty'          => 1,
						'refund_total' => 20,
						'refund_tax'   => array( $rate => 2 ),
					),
				),
			)
		);
		$this->refused( 'cheque' );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$amounts = array_map( static fn( object $refund ): string => wc_format_decimal( $refund->get_amount(), 2 ), $order->get_refunds() );
		sort( $amounts );
		self::assertSame( array( '22.00', '66.00' ), $amounts, 'the deck\'s 60 left and its 6 of tax' );
		self::assertSame( '80.00', wc_format_decimal( $order->get_total_refunded_for_item( $this->item ), 2 ), 'the line refunded once in all' );
		self::assertSame( '8.00', wc_format_decimal( $order->get_tax_refunded_for_item( $this->item, $rate ), 2 ) );
		self::assertSame( '88.00', wc_format_decimal( $order->get_total_refunded(), 2 ) );
		self::assertSame( 1, abs( $order->get_qty_refunded_for_item( $this->item ) ), 'one deck, returned once' );
	}

	public function test_a_refund_woocommerce_does_not_make_leaves_the_graphic_waiting(): void {
		$this->ordered( 'cbuild_refunding' );
		RefundingGateway::$refusing = true;
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_not_refunded', $this->sent( 'refuse', 0 ) );
		self::assertSame( 'pending', $this->review()['state'] );
		self::assertSame( array(), $this->fired );
		self::assertSame( 0.0, (float) wc_get_order( $this->order->get_id() )?->get_total_refunded() );
	}

	public function test_a_second_refusal_while_the_first_refunds_refunds_nothing(): void {
		// A4's audit, F2 (D-2691): a double click on Refuse and refund the deck, the second request arriving while the
		// first is inside WooCommerce's refund.
		$this->ordered( 'cbuild_refunding' );
		$inner = 'not sent';
		add_action(
			'woocommerce_create_refund',
			function () use ( &$inner ): void {
				if ( 'not sent' !== $inner ) {
					return;
				}
				$inner   = 'sent';
				$reasons = ReviewWords::kept( $this->service( PrintTerms::class )->settings() );
				$inner   = $this->service( GraphicApproval::class )->refuse( $this->order->get_id(), $this->item, $reasons[0], $reasons, 1, 'By hand.', 'Failed: %s' )?->value ?? 'refused again';
			}
		);
		self::assertStringContainsString( GraphicReviewActions::SAID . '=refuse', $this->sent( 'refuse', 0 ) );
		self::assertSame( 'cbuild_graphic_review_busy', $inner );
		self::assertCount( 1, RefundingGateway::$refunds, 'refunded once' );
		self::assertSame( '80.00', wc_format_decimal( wc_get_order( $this->order->get_id() )?->get_total_refunded(), 2 ) );
		self::assertFalse( get_option( 'cbuild_refusing_' . $this->order->get_id() . '_' . $this->item ), 'the line let go' );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_decided', $this->sent( 'refuse', 0 ), 'one after the other, decided' );
		self::assertCount( 1, RefundingGateway::$refunds );
		self::assertStringContainsString( 'being approved or refused in another window', $this->said( 'cbuild_graphic_review_busy' ) );
	}

	public function test_a_refusal_on_an_order_not_paid_refunds_nothing_and_says_so(): void {
		// A4's audit, F3 (D-2692): an on-hold order paid by cheque, the money not taken yet.
		$this->ordered( 'cheque', false, false );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$order->update_status( 'on-hold' );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=refuse_unpaid', $this->sent( 'refuse', 1 ) );
		self::assertSame( 0.0, (float) wc_get_order( $this->order->get_id() )?->get_total_refunded() );
		self::assertSame( array(), wc_get_order( $this->order->get_id() )?->get_refunds() );
		self::assertSame( array( 'refused', false ), array( $this->review()['state'], $this->review()['refunded'] ) );
		self::assertNotContains( self::BY_HAND, $this->notes( false ), 'nothing to pay back' );
		// From 1.13.0 the deck comes off the order, and the note says so with the new total (#386, D-3844).
		self::assertCount( 1, array_filter( $this->notes( false ), static fn( string $note ): bool => str_starts_with( $note, 'The deck and its tax came off the order, and its total is now ' ) ) );
		$ours = array_values( array_filter( $this->mails(), fn( array $mail ): bool => str_contains( $mail['subject'], 'can\'t print your graphic' ) ) );
		self::assertCount( 1, $ours );
		self::assertStringContainsString( 'Nothing was taken for the deck, so there is nothing to refund.', html_entity_decode( $ours[0]['body'], ENT_QUOTES ) );
		self::assertStringNotContainsString( 'has refunded', $ours[0]['body'] );
		self::assertStringContainsString( 'Refused. Nothing was refunded, as the order isn\'t paid.', html_entity_decode( $this->box(), ENT_QUOTES ) );
	}

	// Cowork's 1.12.0 review, #386 (Zach's call, 20 December; D-3844): the shopper was told the deck comes off what they
	// pay, and the order's total still held it. Refusing a deck on an order not paid takes the deck and its tax off the
	// order and works its total out again, with a note; the shopper's email gives the new total. The line stays, at
	// nothing, with its graphic's review, and nothing is refunded.
	public function test_a_refusal_on_an_order_not_paid_takes_the_deck_and_its_tax_off_the_total(): void {
		$rate = $this->taxed();
		$this->ordered( 'cheque', true, false );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$order->update_status( 'on-hold' );
		self::assertSame( '143.00', wc_format_decimal( $order->get_total(), 2 ), '80 and 40 and 10 shipping, each with 10 % tax' );
		$this->sent( 'refuse', 1 );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		self::assertSame( '55.00', wc_format_decimal( $order->get_total(), 2 ), 'the wheels and shipping with their tax, and no deck' );
		$line = $order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $line, 'the line stays' );
		self::assertSame( array( '0.00', '0.00', 0.0 ), array( wc_format_decimal( $line->get_subtotal(), 2 ), wc_format_decimal( $line->get_total(), 2 ), (float) ( $line->get_taxes()['total'][ $rate ] ?? 0 ) ) );
		self::assertSame( array(), $order->get_refunds(), 'nothing refunded' );
		self::assertSame( 'refused', $this->review()['state'] );
		$said = array_map( static fn( string $note ): string => html_entity_decode( wp_strip_all_tags( $note ), ENT_QUOTES ), $this->notes( false ) );
		self::assertContains( 'The deck and its tax came off the order, and its total is now ' . html_entity_decode( wp_strip_all_tags( wc_price( 55 ) ), ENT_QUOTES ) . '.', $said );
		// The refused note before it says nothing was taken: the staff are told that once (W5-3, D-3910).
		self::assertSame( array(), array_values( array_filter( $said, static fn( string $note ): bool => str_contains( $note, 'Nothing was refunded' ) ) ) );
		$ours = array_values( array_filter( $this->mails(), fn( array $mail ): bool => str_contains( $mail['subject'], 'can\'t print your graphic' ) ) );
		self::assertCount( 1, $ours );
		self::assertStringContainsString( html_entity_decode( wp_strip_all_tags( wc_price( 55 ) ), ENT_QUOTES ), html_entity_decode( wp_strip_all_tags( $ours[0]['body'] ), ENT_QUOTES ), 'the email gives the new total' );
		// The old total as a price: its bare digits may be part of the order's number, as #11438 was (CI run 51071670521, #397).
		self::assertStringNotContainsString( html_entity_decode( wp_strip_all_tags( wc_price( 143 ) ), ENT_QUOTES ), html_entity_decode( wp_strip_all_tags( $ours[0]['body'] ), ENT_QUOTES ), 'and not the old one' );
	}

	/**
	 * Each coupon type, at 4 off the wheels: its code, its type and its amount, and the order's total before. A fixed
	 * cart discount is shared out evenly a unit, not by price (`WC_Discounts::apply_coupon_fixed_cart()`,
	 * includes/class-wc-discounts.php:493 in 11.4.0), so 8 is 4 off the deck and 4 off the wheels.
	 *
	 * @return array<string, array{string, string, string}>
	 */
	public static function coupons(): array {
		return array(
			'a percentage'          => array( 'percent', '10', '129.80' ),
			'a fixed cart discount' => array( 'fixed_cart', '8', '134.20' ),
			'a fixed product one'   => array( 'fixed_product', '4', '134.20' ),
		);
	}

	/**
	 * The 1.13.0 audit's TST-14 (D-3903): with a coupon on the order, the deck taken off leaves the wheels at what the
	 * coupon made them, and the order's discount is theirs alone, worked out again from its lines. The coupon's own line
	 * keeps what it gave at checkout, as WooCommerce's own Delete item leaves it.
	 *
	 * @dataProvider coupons
	 *
	 * @param string $type   The coupon's type.
	 * @param string $amount Its amount.
	 * @param string $before The order's total with it, before the refusal.
	 */
	public function test_a_refusal_on_an_order_not_paid_with_a_coupon_leaves_the_rest_as_the_coupon_made_it( string $type, string $amount, string $before ): void {
		$this->taxed();
		$this->ordered( 'cheque', true, false );
		$coupon = new WC_Coupon();
		$coupon->set_code( 'cbuild-' . $type );
		$coupon->set_discount_type( $type );
		$coupon->set_amount( $amount );
		$coupon->save();
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		self::assertTrue( $order->apply_coupon( 'cbuild-' . $type ) );
		$order->save();
		$order->update_status( 'on-hold' );
		self::assertSame( $before, wc_format_decimal( $order->get_total(), 2 ), 'the deck and the wheels as the coupon made them, shipping, and 10 % tax' );
		$this->sent( 'refuse', 1 );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		self::assertSame( '50.60', wc_format_decimal( $order->get_total(), 2 ), 'the wheels at 36 and shipping at 10, with their tax' );
		self::assertSame( '4.00', wc_format_decimal( $order->get_discount_total(), 2 ), 'the order\'s discount is the wheels\' alone' );
		self::assertSame( array(), $order->get_refunds(), 'nothing refunded' );
	}

	// Cowork's 1.10.0 review, F2 (#345): nothing prints before approval, so a refused deck is still a blank on the shelf,
	// and 1.10.0 never restocked it (D-2206). Every refusal puts the line's blank back, as WooCommerce's own refund
	// does with "Restock refunded items" ticked: through a gateway that refunds, one the shop pays back by hand, and on
	// an order not paid whose stock was taken on hold. Once, and noted as WooCommerce notes it.
	public function test_every_refusal_puts_the_blank_deck_back_in_stock(): void {
		foreach ( array( 'a gateway that refunds' => array( 'cbuild_refunding', true ), 'paid back by hand' => array( 'cheque', true ), 'an order not paid' => array( 'cheque', false ) ) as $case => [ $gateway, $paid ] ) {
			$this->ordered( $gateway, false, $paid );
			$deck = $this->stocked( 10 );
			if ( ! $paid ) {
				$this->order->update_status( 'on-hold' );
			}
			self::assertSame( 9, wc_get_product( $deck )?->get_stock_quantity(), $case . ': the order took one' );
			$this->sent( 'refuse', 1 );
			self::assertSame( 'refused', $this->review()['state'], $case );
			self::assertNotContains( $this->order->get_id(), self::holders(), $case . ': the refusal lets the graphic go' );
			self::assertSame( 10, wc_get_product( $deck )?->get_stock_quantity(), $case . ': the blank is back on the shelf' );
			self::assertContains( 'Item #' . $deck . ' stock increased from 9 to 10.', $this->notes( false ), $case . ': noted for staff' );
			$item = wc_get_order( $this->order->get_id() )?->get_item( $this->item );
			self::assertInstanceOf( WC_Order_Item_Product::class, $item );
			self::assertSame( 0, (int) $item->get_meta( '_reduced_stock', true ), $case . ': WooCommerce counts nothing left out, so taking the line off the order later adds none back' );
			$this->sent( 'refuse', 1 );
			self::assertSame( 10, wc_get_product( $deck )?->get_stock_quantity(), $case . ': once' );
		}
	}

	public function test_what_woocommerce_said_of_a_refund_it_did_not_make_is_noted_for_staff(): void {
		// A4's audit, F5 (D-2693): the words send staff to the notes, so the notes say why.
		$this->ordered( 'cbuild_refunding' );
		RefundingGateway::$refusing = true;
		$this->sent( 'refuse', 0 );
		self::assertContains( 'WooCommerce couldn\'t refund the deck, so the graphic is still waiting. It said: The gateway refused.', $this->notes( false ) );
		self::assertSame( array(), $this->notes( true ) );
	}
}
