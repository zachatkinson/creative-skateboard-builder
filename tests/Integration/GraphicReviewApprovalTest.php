<?php
/**
 * Approving a graphic, the print file it queues and who may fetch it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewBox;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\GraphicReviewFixture;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Order_Item_Product;
use WPDieException;

/**
 * Spec: Proof, rights, approval and the print file (A3), staff's review of a shopper's graphic on the order (D-2206):
 * approving a graphic, the print file it queues and who may fetch it.
 */
final class GraphicReviewApprovalTest extends IntegrationTestCase {

	use GraphicReviewFixture;

	public function test_approval_is_kept_queues_the_print_file_tells_the_shopper_and_is_announced(): void {
		$back = $this->sent( 'approve' );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=approve', $back );
		self::assertStringEndsWith( '#' . GraphicReviewBox::SAID_ID, $back, 'the notice, which takes focus (F11, D-2695)' );
		$review = $this->review();
		self::assertSame( array( 'approved', '', get_current_user_id() ), array( $review['state'], $review['reason'], $review['by'] ) );
		self::assertTrue( as_has_scheduled_action( GraphicApproval::PRINT_JOB, array( 'order' => $this->order->get_id(), 'item' => $this->item ), \CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys::PRINT_GROUP ), 'in the print jobs\' own group (UPD-6, D-2835)' );
		self::assertContains( 'The shopper\'s graphic for Deck to print is approved and goes to print.', $this->notes( false ) );
		self::assertSame( array(), $this->notes( true ), 'the note is staff\'s: the email tells the shopper (D-2510)' );
		$mails = $this->mails();
		self::assertCount( 1, $mails, 'one email, not WooCommerce\'s customer note too: ' . implode( ' | ', array_column( $mails, 'subject' ) ) );
		self::assertSame( 'Your graphic on order #' . $this->order->get_order_number() . ' is approved', $mails[0]['subject'] );
		// #351 (D-3253): the email names the deck once, in the order's details, and says the days once, on its line.
		$body = html_entity_decode( $mails[0]['body'], ENT_QUOTES );
		self::assertStringContainsString( 'The shop approved your graphic, and your deck goes to print.', $body );
		self::assertSame( 1, substr_count( $body, 'Deck to print' ), 'the deck named once, in the order\'s details' );
		self::assertSame( 1, substr_count( $body, '21 days' ), 'the shop\'s lead days, said once' );
		self::assertStringContainsString( 'The graphic adds 21 days, for the shop to print the deck.', $body, 'the check is done (D-3291)' );
		self::assertStringNotContainsString( 'to check it', $body );
		self::assertSame( array( array( 'cbuild_graphic_approved', array( $this->order->get_id(), $this->item ) ) ), $this->fired );
		self::assertStringContainsString( 'Approved for print.', $this->box() );
		self::assertStringNotContainsString( 'value="approve"', $this->box(), 'decided once' );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_decided', $this->sent( 'approve' ) );
	}

	// Cowork's 1.10.0 review (#349, D-3255): Approve for print stays on an order not paid, but staff are warned first,
	// on the button as the refusal's says it (D-3161), and the shopper's email says printing starts once payment is
	// received.
	public function test_approving_an_order_not_paid_warns_staff_first_and_tells_the_shopper_printing_waits_for_payment(): void {
		$warning = 'This order isn\'t paid yet. A deck printed for an order that is never paid can\'t be sold to anyone else.';
		$box     = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertStringContainsString( 'value="approve">Approve for print</button>', $box, 'a paid order' );
		self::assertStringNotContainsString( $warning, $box );
		$this->ordered( 'cheque', false, false );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertStringContainsString( $warning, $box );
		self::assertStringContainsString( 'value="approve">Approve for print; the order isn\'t paid yet</button>', $box );
		self::assertLessThan( strpos( $box, 'value="approve"' ), strpos( $box, $warning ), 'before the button' );
		reset_phpmailer_instance();
		self::assertStringContainsString( GraphicReviewActions::SAID . '=approve', $this->sent( 'approve' ), 'still offered' );
		$mails = $this->mails();
		self::assertCount( 1, $mails );
		$body = html_entity_decode( $mails[0]['body'], ENT_QUOTES );
		self::assertStringContainsString( 'The shop approved your graphic. Your deck goes to print once your payment is received.', $body );
		self::assertStringNotContainsString( 'your deck goes to print.', $body );
		// Cowork's 1.11.0 review, #367 (D-3712): staff's note says the same as the email, for staff.
		self::assertContains( 'The shopper\'s graphic for Deck to print is approved. It goes to print once the order is paid.', $this->notes( false ) );
		self::assertNotContains( 'The shopper\'s graphic for Deck to print is approved and goes to print.', $this->notes( false ) );
		// The pre-audit walkthrough's defect 6 (D-3291): the deck's line, in the same email, says the same.
		self::assertStringContainsString( 'The shop approved it. It goes to print once your payment is received.', $body );
		self::assertStringNotContainsString( 'and it goes to print', $body );
		self::assertStringNotContainsString( $warning, html_entity_decode( $this->box(), ENT_QUOTES ), 'decided' );
	}

	public function test_the_print_file_is_offered_once_made_and_a_missing_one_is_refused(): void {
		$this->sent( 'approve' );
		self::assertStringContainsString( 'The print file is being made. Reload the order in a minute.', $this->box() );
		$_GET = array(
			'order'    => (string) $this->order->get_id(),
			'item'     => (string) $this->item,
			'_wpnonce' => wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item ) ),
		);
		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, as admin-post.php fires it.
			do_action( 'admin_post_' . GraphicReviewActions::FILE );
			self::fail( 'A print file not made is sent.' );
		} catch ( WPDieException $stopped ) {
			self::assertStringContainsString( 'isn\'t made yet', html_entity_decode( $stopped->getMessage(), ENT_QUOTES ) );
		}
		$item = $this->order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $item );
		$item->update_meta_data( GraphicLineKeys::PRINT, self::TOKEN . '.print.' . $this->item . '.png' );
		$item->save();
		$box = $this->box();
		self::assertStringContainsString( 'Download the print file', $box );
		self::assertStringContainsString( 'action=' . GraphicReviewActions::FILE, html_entity_decode( $box ) );
		self::assertStringContainsString( 'value="again"', $box );
	}

	// The release audit's UPD-3 (D-2835): with no job waiting or running, an approved line with no file says it was not
	// made, where it said "being made" for good.
	public function test_an_approved_line_whose_job_is_gone_says_the_file_was_not_made(): void {
		$this->sent( 'approve' );
		as_unschedule_all_actions( GraphicApproval::PRINT_JOB );
		$box = $this->box();
		self::assertStringNotContainsString( 'The print file is being made.', $box );
		self::assertStringContainsString( 'The print file was not made.', $box );
		self::assertStringContainsString( 'value="again"', $box, 'and offers to make it again' );
	}

	public function test_the_print_file_is_made_again_only_for_an_approved_line(): void {
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_not_approved', $this->sent( 'again' ) );
		$this->sent( 'approve' );
		as_unschedule_all_actions( GraphicApproval::PRINT_JOB );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=again', $this->sent( 'again' ) );
		self::assertTrue( as_has_scheduled_action( GraphicApproval::PRINT_JOB ) );
		self::assertStringContainsString( 'The print file is being made again.', $this->said( 'again' ) );
	}

	public function test_a_cancelled_orders_graphic_is_not_approved_for_print(): void {
		// A4's audit, F3 (D-2692): the order let its graphic go; nothing prints.
		$this->order->update_status( 'cancelled' );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_ended', $this->sent( 'approve' ) );
		self::assertFalse( as_has_scheduled_action( GraphicApproval::PRINT_JOB ) );
		self::assertSame( 'pending', $this->review()['state'] );
	}

	public function test_the_print_file_goes_to_staff_who_may_edit_the_order_alone_with_its_lines_own_nonce(): void {
		// A4's audit, F6 and F8 (D-2695): the download's checks; its headers are PrintDownloadTest's.
		$this->sent( 'approve' );
		$item = $this->order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $item );
		$item->update_meta_data( GraphicLineKeys::PRINT, self::TOKEN . '.print.' . $this->item . '.png' );
		$item->save();
		self::assertSame( 403, $this->fetched( wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item + 1 ) ) ), 'another line\'s nonce' );
		self::assertSame( 403, $this->fetched( 'stale' ) );
		// A plugin that keeps this staff member from this order, by WordPress's meta capability for it.
		$id   = $this->order->get_id();
		$deny = static fn( array $caps, string $cap, int $user, array $args ): array => in_array( $cap, array( 'edit_shop_order', 'edit_post' ), true ) && $id === (int) ( $args[0] ?? 0 ) ? array( 'do_not_allow' ) : $caps;
		add_filter( 'map_meta_cap', $deny, 10, 4 );
		self::assertSame( 403, $this->fetched( wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item ) ) ), 'staff kept from this order' );
		self::assertSame( 403, $this->stopped( 'approve' ), 'nor decide on it' );
		self::assertFalse( $this->added( $this->order ), 'nor see the box' );
		remove_filter( 'map_meta_cap', $deny, 10 );
		self::assertSame( 404, $this->fetched( wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item ) ) ), 'staff reach the file, here not on disk' );
		$this->signedInAs( 'customer' );
		self::assertSame( 403, $this->fetched( wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item ) ) ), 'a shopper' );
	}

	// A4's item 1, the walk of SECURITY.md (D-2712): a decision is taken only on a line the order it names holds. The
	// nonce is the pair's, so staff who may edit one order can't decide on another's line by naming it under theirs:
	// WooCommerce's `get_item()` loads a line by its ID alone, whatever order holds it.
	public function test_a_decision_on_a_line_another_order_holds_is_not_taken(): void {
		$mine = array( $this->order, $this->item );
		$this->ordered( 'cheque' );
		$theirs                      = array( $this->order, $this->item );
		[ $this->order, $this->item ] = $mine;
		$this->sent( 'approve' );
		// Their line, named under this order, with the nonce made for that pair.
		$this->item = $theirs[1];
		$this->sent( 'approve' );
		[ $this->order, $this->item ] = $theirs;
		self::assertSame( 'pending', $this->review()['state'], 'the other order\'s line waits' );
		self::assertCount( 1, $this->fired, 'one approval, on the order\'s own line' );
	}
}
