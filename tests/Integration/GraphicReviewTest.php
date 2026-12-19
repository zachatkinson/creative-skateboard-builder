<?php
/**
 * Staff's review of a shopper's graphic on the order.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use Automattic\WooCommerce\Utilities\OrderUtil;
use CreativeBranding\SkateboardBuilder\Adapter\GraphicPosts;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\HoldingOrders;
use CreativeBranding\SkateboardBuilder\Domain\Time\Moment;
use CreativeBranding\SkateboardBuilder\Order\GraphicOrderHooks;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewBox;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewHooks;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewView;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Service\OrderGraphics;
use CreativeBranding\SkateboardBuilder\Service\OwnGraphics;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\StaffSeesGraphic;
use CreativeBranding\SkateboardBuilder\Tests\Support\DeckOrder;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\RefundingGateway;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use DateTimeImmutable;
use DomainException;
use WC_Order;
use WC_Order_Item_Product;
use WC_Order_Item_Shipping;
use WC_Product_Simple;
use WC_Tax;
use WP_Post;
use WPDieException;

/**
 * Spec: Proof, rights, approval and the print file (A3). Staff who may edit orders see the proof on the order and
 * approve it, which queues the print file, or refuse it with one of the shop's reasons, which refunds the deck's line
 * first: through the gateway where it refunds, by hand where it doesn't, and not at all where WooCommerce can't, when
 * the graphic stays waiting. Each is noted for the shopper and announced (D-2206).
 */
final class GraphicReviewTest extends IntegrationTestCase {

	private const TOKEN = 'cccccccccccccccccccccccccccccccc';

	private const BY_HAND = 'The deck isn\'t refunded yet, as the payment method can\'t send refunds. Pay the shopper back yourself, then press Mark as paid back in the Your own graphic box, which records the refund.';

	private const NEXT = 'To get a deck, reply to this email to choose one of the shop\'s decks, or upload another graphic in the builder and order the deck again.';

	private const OWED = 'Refused. Nothing was paid back, as the payment method can\'t send refunds. Pay the shopper back yourself, then mark it paid back.';

	private WC_Order $order;

	private int $item;

	/**
	 * Whether a mark sent ticks the box's confirmation.
	 */
	private bool $ticked = true;

	/** @var list<array{string, list<mixed>}> */
	private array $fired = array();

	public function set_up(): void {
		parent::set_up();
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		$this->service( GraphicReviewHooks::class )->register();
		RefundingGateway::$refunds  = array();
		RefundingGateway::$refusing = false;
		add_filter( 'woocommerce_payment_gateways', array( self::class, 'gateways' ) );
		update_option( 'woocommerce_cheque_settings', array( 'enabled' => 'yes' ) );
		WC()->payment_gateways()->init();
		foreach ( array( 'cbuild_graphic_approved', 'cbuild_graphic_refused' ) as $hook ) {
			add_action(
				$hook,
				function ( mixed ...$args ) use ( $hook ): void {
					$this->fired[] = array( $hook, $args );
				},
				10,
				3
			);
		}
		// The mailer built once in the test, before the order: a paid order's status change sends WooCommerce's own email,
		// which builds the mailer where none is, and a second built after would hear each graphic action twice (D-2699).
		self::freshMailer();
		$this->ordered( 'cheque' );
		$this->signedInAs( 'shop_manager' );
		reset_phpmailer_instance();
	}

	public function tear_down(): void {
		global $wp_meta_boxes;
		$wp_meta_boxes = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress's own, emptied between tests.
		remove_filter( 'woocommerce_payment_gateways', array( self::class, 'gateways' ) );
		remove_all_actions( 'cbuild_graphic_approved' );
		remove_all_actions( 'cbuild_graphic_refused' );
		delete_option( 'woocommerce_cheque_settings' );
		update_option( 'woocommerce_calc_taxes', 'no' );
		WC()->payment_gateways()->init();
		wp_dequeue_style( GraphicReviewBox::STYLE );
		wp_deregister_style( GraphicReviewBox::STYLE );
		$_POST = array();
		$_GET  = array();
		parent::tear_down();
	}

	/**
	 * WooCommerce's gateways, with one that refunds.
	 *
	 * @param array<mixed> $gateways The gateways.
	 * @return array<mixed>
	 */
	public static function gateways( array $gateways ): array {
		$gateways[] = RefundingGateway::class;
		return $gateways;
	}

	// D-2511: staff's proof draws the shop's bleed, as the print file is made with it: at 1/4 in, the frame is 1/8 in
	// wider and longer on each side than at the default 1/8 in.
	public function test_the_proof_draws_the_shops_bleed(): void {
		self::assertSame( 1, preg_match( '/aspect-ratio:(\d+)\/(\d+)/', $this->box(), $eighth ) );
		update_option( 'cbuild_settings', array( 'graphic_print_bleed' => '0.25' ) + (array) get_option( 'cbuild_settings', array() ) );
		self::assertSame( 1, preg_match( '/aspect-ratio:(\d+)\/(\d+)/', $this->box(), $quarter ) );
		self::assertSame( array( 6350, 6350 ), array( (int) $quarter[1] - (int) $eighth[1], (int) $quarter[2] - (int) $eighth[2] ) );
	}

	// Walkthrough D-8 (D-2827): staff's proof is the shopper's, drawn by the one partial: left to right whatever the
	// page's direction, with the truck holes, and over the wood where the shop leaves white unprinted.
	public function test_staffs_proof_is_the_shoppers_with_the_holes_and_the_wood(): void {
		update_option( 'cbuild_settings', array( 'graphic_white' => 'wood' ) + (array) get_option( 'cbuild_settings', array() ) );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertSame( 1, preg_match( '/<div class="cbuild-graphic__deck cbuild-proof__deck([^"]*)" dir="ltr" role="img" aria-label="([^"]+)"/', $box, $deck ), $box );
		self::assertStringContainsString( 'cbuild-proof--wood', $deck[1], 'white shows the wood, as the shopper saw it' );
		self::assertStringContainsString( 'the truck holes', $deck[2] );
		self::assertSame( 4, substr_count( $box, 'cbuild-graphic__guide--hole' ), 'the truck holes drawn, as sold' );
		update_option( 'cbuild_settings', array( 'graphic_white' => 'white' ) + (array) get_option( 'cbuild_settings', array() ) );
		self::assertStringNotContainsString( 'cbuild-proof--wood', $this->box(), 'where the shop prints white' );
	}

	// ALL-H-1 (D-3340): the proof's art and guides are placed by the one placement rule, which the box prints before the
	// deck's own sheet, as the builder's stylesheet takes it in before the editor's.
	public function test_the_proofs_sheet_places_its_pieces_by_the_one_placement_rule(): void {
		$this->box();
		$after  = implode( '', (array) wp_styles()->get_data( GraphicReviewBox::STYLE, 'after' ) );
		$placed = strpos( $after, 'inset-inline-start:var(--cbuild-layer-x)' );
		self::assertNotFalse( $placed, 'the placement rule is printed' );
		self::assertLessThan( (int) strpos( $after, '.cbuild-graphic__bleed' ), $placed, 'before the deck\'s own sheet' );
	}

	public function test_the_box_shows_the_proof_and_the_forms_to_staff_on_an_order_with_a_graphic_alone(): void {
		$box = $this->box();
		self::assertStringContainsString( 'Waiting for approval. Nothing prints until you approve it.', $box );
		self::assertStringContainsString( 'cbuild-review-graphic__proof', $box );
		self::assertStringContainsString( 'cbuild/v1/graphics/' . self::TOKEN, rawurldecode( $box ), 'the route to the graphic, whatever the permalinks' );
		self::assertStringContainsString( 'value="approve"', $box );
		self::assertStringContainsString( 'value="refuse"', $box );
		self::assertStringContainsString( 'The graphic uses art you don&#039;t own or have permission to print.', $box );
		// D-2208: the box sits inside the order's own form, where a form cannot nest, so its controls name forms printed
		// after it, in the admin footer.
		self::assertStringNotContainsString( '<form', $box, 'no form inside the order\'s form' );
		$forms = $this->forms();
		foreach ( array( 'approve', 'refuse' ) as $form ) {
			$id = 'cbuild-review-graphic-' . $this->item . '-' . $form;
			self::assertStringContainsString( 'form="' . $id . '"', $box, $form . ': the control names its form' );
			self::assertStringContainsString( '<form id="' . $id . '" method="post"', $forms, $form . ': the form, outside the box' );
		}
		self::assertSame( 3, substr_count( $box, 'form="cbuild-review-graphic-' . $this->item . '-' ), 'approve, and the reason and refuse' );
		self::assertStringNotContainsString( '-again"', $forms, 'not yet approved' );
		self::assertSame( 2, substr_count( $forms, 'name="_wpnonce" value="' . wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item ) ) . '"' ) );
		self::assertSame( 2, substr_count( $forms, 'name="order" value="' . $this->order->get_id() . '"' ) );
		self::assertSame( 10, has_action( 'admin_footer', array( $this->service( GraphicReviewHooks::class ), 'forms' ) ), 'printed in the admin footer' );
		self::assertSame( '', $this->forms(), 'printed once' );
		self::assertStringNotContainsString( 'Download the print file', $box );
		$plain = wc_create_order();
		self::assertFalse( $this->added( $plain ), 'an order with no graphic has no box' );
		$this->signedInAs( 'customer' );
		self::assertFalse( $this->added( $this->order ), 'nor does a shopper see one' );
	}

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
		self::assertStringContainsString( 'The shop can\'t print your graphic, and will pay you back for the deck. The graphic is too low in resolution to print well on the deck.', html_entity_decode( $ours[0]['body'], ENT_QUOTES ) );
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

	// D-2497: the deck's line alone, at its total and its tax; the other parts and the shipping are not refunded.
	// Cowork's 1.10.0 review (#348, D-3256): "Printed at 309 DPI" read as if the deck were printed, while it waited and
	// after a refusal. Waiting, it says what it would print at, labelled so; approved, what it prints at; refused, none.
	public function test_the_box_gives_the_print_resolution_once_approved_what_it_would_be_while_waiting_and_none_refused(): void {
		$dpi = static fn( string $box ): int => (int) preg_match( '/\d+ DPI/', $box );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertStringContainsString( 'Would print at 300 DPI at its placed size, once approved.', $box );
		self::assertStringNotContainsString( 'Printed at', $box );
		$this->sent( 'approve' );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertStringContainsString( 'Prints at 300 DPI at its placed size.', $box );
		self::assertStringNotContainsString( 'Would print', $box );
		$this->ordered( 'cbuild_refunding' );
		$this->sent( 'refuse', 1 );
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertSame( 0, $dpi( $box ), 'refused: no resolution' );
		self::assertStringContainsString( 'Open the original', $box, 'the original still opens' );
	}

	// The 1.11.0 audit's ALL-B-1 (D-3329): the staff box's art is worked out against the shop's floor, not the plugin's
	// own, so a graphic at 120 DPI under a floor of 150 is low there as it was in the builder.
	public function test_the_staff_boxs_art_is_banded_against_the_shops_floor(): void {
		$item = $this->order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $item );
		$item->update_meta_data( GraphicLineKeys::LINE, array( 'at' => '0,0,508000,0', 'dpi' => 120 ) + (array) $item->get_meta( GraphicLineKeys::LINE, true ) );
		$item->save();
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$art = fn(): array => (array) ( $this->service( GraphicReviewView::class )->of( $order )[0]['art'] ?? array() );
		self::assertSame( array( 120, 'soft' ), array( $art()['dpi'] ?? null, $art()['band'] ?? null ), 'against the plugin\'s floor of 100' );
		update_option( 'cbuild_settings', array( 'graphic_least_dpi' => 150 ) + (array) get_option( 'cbuild_settings', array() ) );
		self::assertSame( array( 120, 'low' ), array( $art()['dpi'] ?? null, $art()['band'] ?? null ), 'against the shop\'s floor of 150' );
	}

	// The pre-audit walkthrough's defect 12 (D-3293): staff deciding a graphic in the soft band, under 200 DPI, are told
	// the shopper confirmed it may print a little soft and wants it printed as it is, which the cart asked of them.
	public function test_the_box_says_the_shopper_confirmed_a_graphic_that_may_print_a_little_soft(): void {
		$confirmed = 'The shopper confirmed it may print a little soft, and wants it printed as it is.';
		self::assertStringNotContainsString( $confirmed, html_entity_decode( $this->box(), ENT_QUOTES ), 'at 300 DPI, sharp' );
		foreach ( array( 199 => true, 200 => false, 126 => true ) as $dpi => $soft ) {
			$item = wc_get_order( $this->order->get_id() )?->get_item( $this->item );
			self::assertInstanceOf( WC_Order_Item_Product::class, $item );
			$item->update_meta_data( GraphicLineKeys::LINE, array( 'dpi' => $dpi ) + (array) $item->get_meta( GraphicLineKeys::LINE, true ) );
			$item->save();
			$box = html_entity_decode( $this->box(), ENT_QUOTES );
			self::assertSame( $soft, str_contains( $box, 'Would print at ' . $dpi . ' DPI at its placed size, once approved. ' . $confirmed ), $dpi . ' DPI' );
		}
		$this->sent( 'approve' );
		self::assertStringContainsString( 'Prints at 126 DPI at its placed size. ' . $confirmed, html_entity_decode( $this->box(), ENT_QUOTES ), 'approved' );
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

	// Cowork's 1.10.0 review, F3 (#346, D-3254): the refusal email said only that the deck won't be printed. It says the
	// rest of the order goes ahead, as D-2206 keeps it, and how to get a deck.
	public function test_the_refusal_email_says_the_rest_of_the_order_goes_ahead_and_how_to_get_a_deck(): void {
		$this->ordered( 'cbuild_refunding', true );
		$body = $this->refusedMail();
		self::assertStringContainsString( 'The shop can\'t print your graphic, and has refunded the deck.', $body );
		self::assertStringContainsString( 'The rest of your order goes ahead as ordered.', $body );
		self::assertStringContainsString( self::NEXT, $body );
		self::assertLessThan( strpos( $body, 'Wheels' ), strpos( $body, self::NEXT ), 'above the order\'s details' );
	}

	// Cowork's 1.11.0 review, #365 (D-3713): an assembled board waits for its deck, so the email says so and doesn't say
	// the rest of the order goes ahead; a build that isn't assembled goes ahead as before.
	public function test_the_refusal_email_says_an_assembled_board_waits_for_its_deck(): void {
		foreach ( array( true, false ) as $assembled ) {
			reset_phpmailer_instance();
			$this->ordered( 'cbuild_refunding' );
			$this->built( $assembled );
			$body = $this->refusedMail();
			self::assertStringContainsString( self::NEXT, $body );
			// The 1.12.0 release audit (D-3742): once, in the order's details; the email's own words don't repeat it.
			self::assertSame( $assembled ? 1 : 0, substr_count( $body, 'Your board waits for its deck' ) );
			if ( $assembled ) {
				self::assertStringNotContainsString( 'The rest of your order goes ahead as ordered.', $body, 'nothing outside the build' );
			} else {
				self::assertStringNotContainsString( 'Your board waits', $body );
				self::assertStringContainsString( 'The rest of your order goes ahead as ordered.', $body, 'the kit\'s line goes ahead' );
			}
		}
	}

	// The 1.12.0 release audit (D-3742): an unpaid deck's refusal email says the deck comes off what is paid once, in the
	// order's details, not in its own words too.
	public function test_the_refusal_email_says_the_deck_comes_off_what_you_pay_once(): void {
		$this->ordered( 'cheque', false, false );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$order->update_status( 'on-hold' );
		$body = $this->refusedMail();
		self::assertSame( 1, substr_count( $body, 'The deck comes off what you pay.' ) );
		self::assertStringContainsString( 'Nothing was taken for the deck, so there is nothing to refund.', $body );
	}

	// The 1.12.0 walkthrough, defects 5 and 6: the deck's line, which My account and the order received page read, says
	// what the refusal email says: an assembled board waits for its deck, and an unpaid deck comes off what is paid.
	public function test_the_decks_line_says_the_board_waits_and_the_deck_comes_off(): void {
		$line = function (): string {
			$order = wc_get_order( $this->order->get_id() );
			self::assertInstanceOf( WC_Order::class, $order );
			$item = $order->get_item( $this->item );
			self::assertInstanceOf( WC_Order_Item_Product::class, $item );
			foreach ( $item->get_formatted_meta_data() as $meta ) {
				if ( 'Your own graphic' === $meta->display_key ) {
					return html_entity_decode( wp_strip_all_tags( (string) $meta->display_value ), ENT_QUOTES );
				}
			}
			return '';
		};
		$waits = 'Your board waits for its deck, as the shop can\'t assemble it without one.';
		foreach ( array( true, false ) as $assembled ) {
			$this->ordered( 'cbuild_refunding' );
			$this->built( $assembled );
			$this->sent( 'refuse', 0 );
			$said = $line();
			self::assertStringContainsString( 'The shop can\'t print it', $said );
			$assembled ? self::assertStringContainsString( $waits, $said ) : self::assertStringNotContainsString( 'waits', $said );
			self::assertStringNotContainsString( 'comes off', $said, 'a paid deck was refunded' );
		}
		$this->ordered( 'cheque', false, false );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$order->update_status( 'on-hold' );
		$this->sent( 'refuse', 1 );
		self::assertStringContainsString( 'Nothing was taken for the deck, so there is nothing to refund. The deck comes off what you pay.', $line() );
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

	public function test_a_refusal_needs_one_of_the_shops_reasons_and_the_shops_own_replace_the_plugins(): void {
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_no_reason', $this->sent( 'refuse' ) );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_no_reason', $this->sent( 'refuse', 3 ) );
		self::assertSame( 'pending', $this->review()['state'] );
		update_option( 'cbuild_settings', array( 'graphic_refusals' => "Not on our decks.\nAsk us first." ) );
		$box = $this->box();
		self::assertStringContainsString( 'Ask us first.', $box );
		self::assertStringNotContainsString( 'too low in resolution', $box );
		$this->sent( 'refuse', 1 );
		self::assertSame( 'Ask us first.', $this->review()['reason'] );
		self::assertStringContainsString( 'Choose a reason to refuse the graphic.', $this->said( 'cbuild_graphic_review_no_reason' ) );
	}

	public function test_a_stale_nonce_another_lines_nonce_or_a_user_who_cannot_edit_orders_is_refused(): void {
		self::assertSame( 403, $this->stopped( 'approve', null, 'stale' ) );
		self::assertSame( 403, $this->stopped( 'approve', null, wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item + 1 ) ) ) );
		$this->signedInAs( 'customer' );
		self::assertSame( 403, $this->stopped( 'approve' ) );
		self::assertSame( 'pending', $this->review()['state'] );
		self::assertSame( array(), $this->fired );
	}

	// The release audit's SEC-4 (D-2832): "staff may see this order's graphic" is one rule, the order's own edit
	// capability. A role that edits orders without managing WooCommerce was shown the box with an image the route
	// refused; it gets one answer from the image's read, the box, the decisions and the print file's download, and a
	// plugin that keeps it from this order changes all four.
	public function test_a_role_that_edits_orders_without_managing_woocommerce_gets_one_answer_everywhere(): void {
		add_role( 'cbuild_order_clerk', 'Order clerk', array_fill_keys( array( 'read', 'edit_shop_orders', 'edit_others_shop_orders', 'edit_published_shop_orders', 'edit_private_shop_orders', 'read_shop_order', 'read_private_shop_orders' ), true ) );
		try {
			$this->signedInAs( 'cbuild_order_clerk' );
			$id  = $this->order->get_id();
			$own = $this->service( OrderGraphics::class );
			self::assertFalse( current_user_can( 'manage_woocommerce' ) );
			self::assertTrue( StaffSeesGraphic::may( $id, $this->order->get_type() ), 'the rule' );
			self::assertNotNull( $own->find( self::TOKEN, $id ), 'the image, read on the order\'s behalf' );
			self::assertNull( $this->service( OwnGraphics::class )->find( self::TOKEN ), 'not on no order\'s' );
			self::assertNull( $own->find( self::TOKEN, $id + 1000 ), 'nor on one that doesn\'t hold it' );
			self::assertStringContainsString( 'order=' . $id, $this->box(), 'the box asks for its images on the order\'s behalf' );
			self::assertSame( 404, $this->fetched( wp_create_nonce( GraphicReviewActions::nonce( $id, $this->item ) ) ), 'the download: allowed, and no file made yet' );
			$this->sent( 'approve' );
			self::assertSame( 'approved', $this->review()['state'], 'the decision' );

			$deny = static fn( array $caps, string $cap, int $user, array $args ): array => in_array( $cap, array( 'edit_shop_order', 'edit_post' ), true ) && $id === (int) ( $args[0] ?? 0 ) ? array( 'do_not_allow' ) : $caps;
			add_filter( 'map_meta_cap', $deny, 10, 4 );
			try {
				self::assertFalse( StaffSeesGraphic::may( $id, $this->order->get_type() ) );
				self::assertNull( $own->find( self::TOKEN, $id ) );
				self::assertFalse( $this->added( $this->order ) );
				self::assertSame( 403, $this->fetched( wp_create_nonce( GraphicReviewActions::nonce( $id, $this->item ) ) ) );
				self::assertSame( 403, $this->stopped( 'approve' ) );
			} finally {
				remove_filter( 'map_meta_cap', $deny, 10 );
			}
		} finally {
			remove_role( 'cbuild_order_clerk' );
		}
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
		self::assertContains( 'Nothing was refunded, as the order isn\'t paid. Take the deck off the order before it is paid.', $this->notes( false ) );
		$ours = array_values( array_filter( $this->mails(), fn( array $mail ): bool => str_contains( $mail['subject'], 'can\'t print your graphic' ) ) );
		self::assertCount( 1, $ours );
		self::assertStringContainsString( 'Nothing was taken for the deck, so there is nothing to refund.', html_entity_decode( $ours[0]['body'], ENT_QUOTES ) );
		self::assertStringNotContainsString( 'has refunded', $ours[0]['body'] );
		self::assertStringContainsString( 'Refused. Nothing was refunded, as the order isn\'t paid.', html_entity_decode( $this->box(), ENT_QUOTES ) );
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

	public function test_a_cancelled_orders_graphic_is_not_approved_for_print(): void {
		// A4's audit, F3 (D-2692): the order let its graphic go; nothing prints.
		$this->order->update_status( 'cancelled' );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_ended', $this->sent( 'approve' ) );
		self::assertFalse( as_has_scheduled_action( GraphicApproval::PRINT_JOB ) );
		self::assertSame( 'pending', $this->review()['state'] );
	}

	public function test_the_plugins_reason_is_kept_in_english_and_told_in_each_readers_language(): void {
		// A4's audit, F4 (D-2694): staff decide in French, their own language in wp-admin; the shop's site is in English,
		// which WooCommerce switches to for a customer's email (wc_switch_to_site_locale()). The French stands for the
		// staff member's loaded translation, and gives way while the locale is switched, as WordPress's switch does.
		$french = array( 'The graphic is too low in resolution to print well on the deck.' => 'La résolution de l’image est trop basse pour bien l’imprimer sur la planche.' );
		add_filter(
			'gettext_creative-skateboard-builder',
			static fn( string $translation, string $text ): string => is_locale_switched() ? $translation : ( $french[ $text ] ?? $translation ),
			10,
			2
		);
		// The staff member's own locale, as wp-admin determines it from their profile.
		add_filter( 'pre_determine_locale', static fn(): string => 'fr_CA' );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=refuse', $this->sent( 'refuse', 1 ) );
		self::assertStringContainsString( 'La résolution de l’image est trop basse', $this->box(), 'staff read it in French' );
		self::assertSame( 'The graphic is too low in resolution to print well on the deck.', $this->review()['reason'] );
		$ours = array_values( array_filter( $this->mails(), fn( array $mail ): bool => str_contains( $mail['subject'], 'can\'t print your graphic' ) ) );
		self::assertCount( 1, $ours );
		self::assertStringContainsString( 'The graphic is too low in resolution to print well on the deck.', $ours[0]['body'] );
		self::assertStringNotContainsString( 'La résolution', $ours[0]['body'] );
	}

	public function test_a_reason_from_a_form_drawn_before_the_shop_changed_its_reasons_is_refused(): void {
		// A4's audit, F9 (D-2694): the box drawn, then the shop's reasons changed, then the form sent.
		$keys = array_keys( ReviewWords::reasons( $this->service( PrintTerms::class )->settings() ) );
		update_option( 'cbuild_settings', array( 'graphic_refusals' => "Not on our decks.\nAsk us first." ) );
		$this->post( 'refuse', null, wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item ) ) );
		$_POST['reason'] = $keys[0];
		$catch           = static function ( string $location ): never {
			throw new DomainException( $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- caught by the test.
		};
		add_filter( 'wp_redirect', $catch );
		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, as admin-post.php fires it.
			do_action( 'admin_post_' . GraphicReviewActions::ACTION );
			self::fail( 'No redirect.' );
		} catch ( DomainException $redirect ) {
			self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_no_reason', $redirect->getMessage() );
		} finally {
			remove_filter( 'wp_redirect', $catch );
			$_POST = array();
		}
		self::assertSame( 'pending', $this->review()['state'] );
	}

	public function test_what_woocommerce_said_of_a_refund_it_did_not_make_is_noted_for_staff(): void {
		// A4's audit, F5 (D-2693): the words send staff to the notes, so the notes say why.
		$this->ordered( 'cbuild_refunding' );
		RefundingGateway::$refusing = true;
		$this->sent( 'refuse', 0 );
		self::assertContains( 'WooCommerce couldn\'t refund the deck, so the graphic is still waiting. It said: The gateway refused.', $this->notes( false ) );
		self::assertSame( array(), $this->notes( true ) );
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

	public function test_the_notices_say_the_shopper_is_emailed_only_where_the_email_is_sent(): void {
		// A4's audit, F10 (D-2695).
		self::assertStringContainsString( 'Approved. The print file is being made, and the shopper is emailed.', $this->said( 'approve' ) );
		self::assertStringContainsString( 'Refused. The deck is refunded, and the shopper is emailed why.', $this->said( 'refuse' ) );
		update_option( 'woocommerce_cbuild_graphic_approved_settings', array( 'enabled' => 'no' ) );
		update_option( 'woocommerce_cbuild_graphic_refused_settings', array( 'enabled' => 'no' ) );
		self::freshMailer();
		self::assertStringContainsString( 'Approved. The print file is being made.<', $this->said( 'approve' ) );
		self::assertStringContainsString( 'Refused. The deck is refunded.<', $this->said( 'refuse' ) );
		self::assertStringContainsString( 'Refused. Nothing was refunded, as the order isn\'t paid.<', $this->said( 'refuse_unpaid' ) );
		self::assertStringContainsString( '>Refused.<', $this->said( 'refuse_by_hand' ) );
		// The 1.11.0 release audit's A-13 (D-3557): the mark's notice, by WooCommerce's refunded order email.
		update_option( 'woocommerce_customer_refunded_order_settings', array( 'enabled' => 'no' ) );
		self::freshMailer();
		self::assertStringContainsString( 'Marked as paid back. The deck\'s refund is recorded in WooCommerce.<', $this->said( 'paid_back' ) );
	}

	public function test_each_lines_buttons_are_named_by_its_deck_and_the_notice_takes_focus(): void {
		// A4's audit, F11 (D-2695): two decks with a graphic on one order give two Approve for print buttons, each named
		// with its deck; the notice the redirect names can take focus, which a role="status" there at load never says.
		$box = $this->box();
		$id  = 'cbuild-review-graphic-' . $this->item;
		self::assertStringContainsString( 'id="' . $id . '-approve-button" aria-labelledby="' . $id . '-approve-button ' . $id . '"', $box );
		self::assertStringContainsString( 'id="' . $id . '-refuse-button" aria-labelledby="' . $id . '-refuse-button ' . $id . '"', $box );
		self::assertStringContainsString( '<h3 id="' . $id . '">Deck to print</h3>', $box );
		// The 1.11.0 release audit's U-3 (D-3558): the refusal's reason is named with its deck too, as its label says it.
		self::assertStringContainsString( 'id="' . $id . '-reason" aria-labelledby="' . $id . '-reason-label ' . $id . '"', $box );
		self::assertStringContainsString( '<label id="' . $id . '-reason-label" for="' . $id . '-reason">', $box );
		$said = $this->said( 'approve' );
		self::assertStringContainsString( 'id="' . GraphicReviewBox::SAID_ID . '"', $said );
		self::assertStringContainsString( 'tabindex="-1"', $said, 'focusable, so the redirect\'s fragment moves focus there (proof.spec.ts)' );
		self::assertStringNotContainsString( 'role="status"', $said );
	}

	public function test_the_proof_draws_the_display_copy_and_links_the_original(): void {
		// A4's audit, F12 (D-2695): not the original of up to 30 megapixels on each load of the order.
		$box = html_entity_decode( $this->box(), ENT_QUOTES );
		self::assertSame( 1, preg_match( '/<img class="cbuild-graphic__art cbuild-proof__art"[^>]*src="([^"]+)"/', $box, $img ) );
		self::assertStringContainsString( 'size=view', $img[1] );
		self::assertSame( 1, preg_match( '/<a [^>]*href="([^"]+)"[^>]*>\s*Open the original/', $box, $link ) );
		self::assertStringNotContainsString( 'size=view', $link[1] );
		// SEC-10 (D-2876): neither address carries a REST nonce; each carries the graphic's read nonce and the order.
		foreach ( array( $img[1], $link[1] ) as $address ) {
			self::assertStringNotContainsString( '_wpnonce', $address );
			self::assertStringContainsString( \CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce::PARAM . '=' . \CreativeBranding\SkateboardBuilder\Rest\GraphicReadNonce::of( self::TOKEN ), $address );
			self::assertStringContainsString( 'order=' . $this->order->get_id(), $address );
		}
		// The 1.10.0 audit's UX-6 (D-2922): two decks give two links, each named with its deck, and each says it
		// opens a new tab, as the Build box's ticket link does.
		$id = 'cbuild-review-graphic-' . $this->item;
		self::assertStringContainsString( 'id="' . $id . '-original" aria-labelledby="' . $id . '-original ' . $id . '" href="', $box );
		self::assertSame( 1, preg_match( '/target="_blank" rel="noopener">\s*Open the original\s*<span class="screen-reader-text">\(opens in a new tab\)<\/span>\s*<\/a>/', $box ) );
	}

	/**
	 * Ask for the print file, and the status it was stopped with (refusal()).
	 *
	 * @param string $nonce The nonce sent.
	 */
	private function fetched( string $nonce ): int {
		$_GET = array(
			'order'    => (string) $this->order->get_id(),
			'item'     => (string) $this->item,
			'_wpnonce' => $nonce,
		);
		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, as admin-post.php fires it.
			do_action( 'admin_post_' . GraphicReviewActions::FILE );
		} catch ( WPDieException $stopped ) {
			return self::refusal( $stopped );
		} finally {
			$_GET = array();
		}
		self::fail( 'Not stopped.' );
	}

	/**
	 * An order for a deck with a graphic on its line, its review waiting, paid with a gateway.
	 *
	 * @param string $gateway The gateway's ID.
	 * @param bool   $whole   Whether wheels and shipping come too.
	 * @param bool   $paid    Whether it is paid.
	 */
	private function ordered( string $gateway, bool $whole = false, bool $paid = true ): void {
		$deck = new WC_Product_Simple();
		$deck->set_name( 'Deck to print' );
		$deck->set_status( 'publish' );
		$deck->set_regular_price( '80' );
		$deck->save();
		$order      = wc_create_order();
		$this->item = (int) $order->add_product( $deck, 1 );
		if ( $whole ) {
			$wheels = new WC_Product_Simple();
			$wheels->set_name( 'Wheels' );
			$wheels->set_status( 'publish' );
			$wheels->set_regular_price( '40' );
			$wheels->save();
			$order->add_product( $wheels, 1 );
			$shipping = new WC_Order_Item_Shipping();
			$shipping->set_method_title( 'Flat rate' );
			$shipping->set_method_id( 'flat_rate' );
			$shipping->set_total( '10' );
			$order->add_item( $shipping );
			$order->set_billing_country( WC()->countries->get_base_country() );
			$order->set_shipping_country( WC()->countries->get_base_country() );
		}
		$order->set_billing_email( 'shopper+1@example.com' );
		$order->set_payment_method( $gateway );
		$order->calculate_totals();
		if ( $paid ) {
			// Paid, so a refusal has something to refund (D-2692).
			$order->set_status( 'processing' );
			$order->set_date_paid( time() );
		}
		$order->save();
		$item = $order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $item );
		DeckOrder::carries( $item, self::TOKEN, $deck->get_id(), array( 'holes' => array( array( -20638, 177800 ), array( 20638, 177800 ), array( -20638, -177800 ), array( 20638, -177800 ) ) ) );
		$this->order = $order;
		if ( null === $this->service( GraphicStore::class )->find( self::TOKEN ) ) {
			$this->service( GraphicStore::class )->add( new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, 2400, 9600, 1000, new DateTimeImmutable( '2026-12-06 12:00:00' ), $order->get_id() ) );
		}
		// Each order holds the graphic, as checkout's hook has it hold it: a second order in a test made its line name a
		// graphic only the first held, so a refusal's release on it was never seen (the 1.11.0 audit's ALL-L-6).
		// Read again, as checkout's hook reads the order it is handed: the line's meta saved above is in it.
		$this->service( GraphicOrderHooks::class )->hold( wc_get_order( $order->get_id() ) );
		self::assertContains( $order->get_id(), self::holders(), 'the order holds its graphic' );
	}

	/**
	 * Refuse the line for the first reason: the one "can't print your graphic" email sent, its body as read.
	 */
	private function refusedMail(): string {
		$this->sent( 'refuse', 0 );
		$ours = array_values( array_filter( $this->mails(), fn( array $mail ): bool => str_contains( $mail['subject'], 'can\'t print your graphic' ) ) );
		self::assertCount( 1, $ours );
		return html_entity_decode( $ours[0]['body'], ENT_QUOTES );
	}

	/**
	 * Make the order's deck line part of a build, with the build's kit line, assembled or not, as checkout writes them.
	 *
	 * @param bool $assembled Whether the build is assembled.
	 */
	private function built( bool $assembled ): void {
		$kit = new WC_Product_Simple();
		$kit->set_name( 'Kit' );
		$kit->set_status( 'publish' );
		$kit->set_regular_price( '0' );
		$kit->save();
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$line = $order->get_item( (int) $order->add_product( $kit, 1 ) );
		$deck = $order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $line );
		self::assertInstanceOf( WC_Order_Item_Product::class, $deck );
		$line->update_meta_data( Options::ORDER_BUILD, 'build-365' );
		$line->update_meta_data( Options::ORDER_ROLE, Options::ROLE_KIT );
		$line->update_meta_data( Options::ORDER_SNAPSHOT, array( 'assembly' => $assembled ) );
		$line->save();
		$deck->update_meta_data( Options::ORDER_BUILD, 'build-365' );
		$deck->update_meta_data( Options::ORDER_ROLE, Options::ROLE_PART );
		$deck->save();
		$this->order = $order;
	}

	/**
	 * The orders that hold the graphic, as kept on its post.
	 *
	 * @return list<int>
	 */
	private static function holders(): array {
		$posts = GraphicPosts::found( array( 'name' => self::TOKEN ) );
		self::assertCount( 1, $posts );
		wp_cache_delete( $posts[0]->ID, 'post_meta' );
		$meta = get_post_meta( $posts[0]->ID, GraphicKeys::META, true );
		self::assertIsArray( $meta );
		// By the one rule the plugin reads them by: the list, or the first order alone where none is listed.
		return HoldingOrders::from( is_array( $meta['orders'] ?? null ) ? array_map( 'intval', array_values( $meta['orders'] ) ) : array(), (int) ( $meta['order'] ?? 0 ) );
	}

	/**
	 * Refuse the line for the second reason, and where the gateway can't send the refund, mark it paid back, as staff
	 * do once they have paid the shopper (D-3176).
	 *
	 * @param string $gateway The order's gateway.
	 */
	private function refused( string $gateway ): void {
		$this->sent( 'refuse', 1 );
		if ( 'cheque' === $gateway ) {
			self::assertStringContainsString( GraphicReviewActions::SAID . '=paid_back', $this->sent( 'paid_back' ) );
		}
	}

	/**
	 * The deck's stock kept by WooCommerce, then the order's stock taken, as a paid or held order takes it: the deck's ID.
	 *
	 * @param int $stock The deck's stock before the order.
	 */
	private function stocked( int $stock ): int {
		$item = $this->order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $item );
		$deck = wc_get_product( $item->get_product_id() );
		self::assertInstanceOf( \WC_Product::class, $deck );
		$deck->set_manage_stock( true );
		$deck->set_stock_quantity( $stock );
		$deck->save();
		wc_reduce_stock_levels( $this->order->get_id() );
		return $deck->get_id();
	}

	/**
	 * Taxes on, at 10 % in the shop's country, for this test alone: the rate's ID.
	 */
	private function taxed(): int {
		update_option( 'woocommerce_calc_taxes', 'yes' );
		update_option( 'woocommerce_prices_include_tax', 'no' );
		return (int) WC_Tax::_insert_tax_rate(
			array(
				'tax_rate_country' => WC()->countries->get_base_country(),
				'tax_rate'         => '10.0000',
				'tax_rate_name'    => 'Tax',
				'tax_rate_class'   => '',
				'tax_rate_shipping' => '1',
			)
		);
	}

	/**
	 * The emails sent to the shopper in this test: each one's subject and body.
	 *
	 * @return list<array{subject: string, body: string}>
	 */
	private function mails(): array {
		$mails = array();
		foreach ( tests_retrieve_phpmailer_instance()->mock_sent as $sent ) {
			if ( 'shopper+1@example.com' === ( $sent['to'][0][0] ?? '' ) ) {
				$mails[] = array(
					'subject' => (string) $sent['subject'],
					'body'    => (string) $sent['body'],
				);
			}
		}
		return $mails;
	}

	/**
	 * The line's review as kept.
	 *
	 * @return array<string, mixed>
	 */
	private function review(): array {
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		$review = $order->get_item( $this->item ) ? $order->get_item( $this->item )->get_meta( GraphicLineKeys::REVIEW, true ) : null;
		self::assertIsArray( $review );
		return $review;
	}

	/**
	 * The order's notes, for the shopper or for staff.
	 *
	 * @param bool $customer Whether the shopper's.
	 * @return list<string>
	 */
	private function notes( bool $customer ): array {
		$notes = wc_get_order_notes( array( 'order_id' => $this->order->get_id() ) );
		return array_values( array_map( static fn( object $note ): string => (string) $note->content, array_filter( $notes, static fn( object $note ): bool => $customer === (bool) $note->customer_note ) ) );
	}

	/**
	 * Send a decision as the box's form does, and where the answer redirects.
	 *
	 * @param string   $decision The decision.
	 * @param int|null $reason   The reason's index, or null for none.
	 */
	private function sent( string $decision, ?int $reason = null ): string {
		$this->post( $decision, $reason, wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item ) ) );
		$catch = static function ( string $location ): never {
			throw new DomainException( $location ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- caught by the test.
		};
		add_filter( 'wp_redirect', $catch );
		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, as admin-post.php fires it.
			do_action( 'admin_post_' . GraphicReviewActions::ACTION );
		} catch ( DomainException $redirect ) {
			return $redirect->getMessage();
		} finally {
			remove_filter( 'wp_redirect', $catch );
			$_POST = array();
		}
		self::fail( 'No redirect.' );
	}

	/**
	 * The status a stop answered, held to its words: 403 says who may review or that the form expired, 404 that the
	 * print file isn't made yet. Any other stop, WordPress's own denial among them, fails here rather than passing as
	 * a refusal or as a file not made (the 1.11.0 audit's ALL-L-4 and ALL-L2-4).
	 *
	 * @param WPDieException $stopped The stop.
	 */
	private static function refusal( WPDieException $stopped ): int {
		$said  = html_entity_decode( $stopped->getMessage(), ENT_QUOTES );
		$words = array(
			403 => array( 'You are not allowed to review shoppers\' graphics.', 'This form has expired. Go back to the order and try again.' ),
			404 => array( 'This print file isn\'t made yet, or is gone. Make it again from the order.' ),
		);
		$code  = (int) $stopped->getCode();
		self::assertContains( $said, $words[ $code ] ?? array(), 'It was stopped with ' . $code . ': ' . $said );
		return $code;
	}

	/**
	 * Send a decision and the status it was stopped with.
	 *
	 * @param string      $decision The decision.
	 * @param int|null    $reason   The reason's index.
	 * @param string|null $nonce    The nonce, or null for the line's own.
	 */
	private function stopped( string $decision, ?int $reason = null, ?string $nonce = null ): int {
		$this->post( $decision, $reason, $nonce ?? wp_create_nonce( GraphicReviewActions::nonce( $this->order->get_id(), $this->item ) ) );
		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, as admin-post.php fires it.
			do_action( 'admin_post_' . GraphicReviewActions::ACTION );
		} catch ( WPDieException $stopped ) {
			return self::refusal( $stopped );
		} finally {
			$_POST = array();
		}
		self::fail( 'Not stopped.' );
	}

	/**
	 * Fill the box's form.
	 *
	 * @param string   $decision The decision.
	 * @param int|null $reason   The reason's index.
	 * @param string   $nonce    The nonce.
	 */
	private function post( string $decision, ?int $reason, string $nonce ): void {
		$_POST = array(
			'action'   => GraphicReviewActions::ACTION,
			'order'    => (string) $this->order->get_id(),
			'item'     => (string) $this->item,
			'decision' => $decision,
			'_wpnonce' => $nonce,
		);
		if ( 'paid_back' === $decision && $this->ticked ) {
			// The box's confirmation, ticked as the browser requires before it sends the mark (D-3295).
			$_POST['paid'] = '1';
		}
		if ( null !== $reason ) {
			// The key the box's form sends for the reason at that place, as the reasons stand now (D-2694).
			$keys            = array_keys( ReviewWords::reasons( $this->service( PrintTerms::class )->settings() ) );
			$_POST['reason'] = $keys[ $reason ] ?? 'none';
		}
	}

	/**
	 * What the box says after a decision went as `$code` says.
	 *
	 * @param string $code The order screen's parameter.
	 */
	private function said( string $code ): string {
		$_GET[ GraphicReviewActions::SAID ] = $code;
		return html_entity_decode( $this->box(), ENT_QUOTES );
	}

	/**
	 * Whether `add_meta_boxes` adds the box to an order's screen.
	 *
	 * @param WC_Order $order The order.
	 */
	private function added( WC_Order $order ): bool {
		global $wp_meta_boxes;
		$wp_meta_boxes = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress's own, emptied for each screen.
		$screen        = wc_get_page_screen_id( 'shop-order' );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, as the order's screen fires it.
		do_action( 'add_meta_boxes', $screen, self::subject( $order ) );
		return isset( $wp_meta_boxes[ $screen ]['normal']['high'][ GraphicReviewBox::ID ] );
	}

	/**
	 * The box as the order's screen draws it.
	 */
	private function box(): string {
		global $wp_meta_boxes;
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		self::assertTrue( $this->added( $order ) );
		$box = $wp_meta_boxes[ wc_get_page_screen_id( 'shop-order' ) ]['normal']['high'][ GraphicReviewBox::ID ];
		self::assertIsCallable( $box['callback'] );
		ob_start();
		call_user_func( $box['callback'], self::subject( $order ), $box );
		return (string) ob_get_clean();
	}

	/**
	 * The box's forms, as the admin footer prints them once the box is added.
	 */
	private function forms(): string {
		global $wp_meta_boxes;
		$box = $wp_meta_boxes[ wc_get_page_screen_id( 'shop-order' ) ]['normal']['high'][ GraphicReviewBox::ID ];
		self::assertIsArray( $box['callback'] );
		self::assertInstanceOf( GraphicReviewBox::class, $box['callback'][0] );
		ob_start();
		$box['callback'][0]->forms();
		return (string) ob_get_clean();
	}

	/**
	 * What the order's screen passes for the order: the order with HPOS on, its post with it off.
	 *
	 * @param WC_Order $order The order.
	 */
	private static function subject( WC_Order $order ): WC_Order|WP_Post {
		if ( OrderUtil::custom_orders_table_usage_is_enabled() ) {
			return $order;
		}
		$post = get_post( $order->get_id() );
		self::assertInstanceOf( WP_Post::class, $post );
		return $post;
	}
}
