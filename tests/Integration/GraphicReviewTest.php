<?php
/**
 * Staff's review of a shopper's graphic on the order.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use Automattic\WooCommerce\Utilities\OrderUtil;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewBox;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewHooks;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\GraphicApproval;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\RefundingGateway;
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

	private const BY_HAND = 'The deck\'s refund is recorded, but the payment method can\'t send it. Pay it back to the shopper yourself.';

	private WC_Order $order;

	private int $item;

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
		$this->ordered( 'cheque' );
		$this->as( 'shop_manager' );
		self::freshMailer();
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
		$this->as( 'customer' );
		self::assertFalse( $this->added( $this->order ), 'nor does a shopper see one' );
	}

	public function test_approval_is_kept_queues_the_print_file_tells_the_shopper_and_is_announced(): void {
		$back = $this->sent( 'approve' );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=approve', $back );
		self::assertStringEndsWith( '#' . GraphicReviewBox::ID, $back );
		$review = $this->review();
		self::assertSame( array( 'approved', '', get_current_user_id() ), array( $review['state'], $review['reason'], $review['by'] ) );
		self::assertTrue( as_has_scheduled_action( GraphicApproval::PRINT_JOB, array( 'order' => $this->order->get_id(), 'item' => $this->item ), 'creative-skateboard-builder' ) );
		self::assertContains( 'Your own graphic on Deck to print is approved and goes to print.', $this->notes( false ) );
		self::assertSame( array(), $this->notes( true ), 'the note is staff\'s: the email tells the shopper (D-2510)' );
		$mails = $this->mails();
		self::assertCount( 1, $mails, 'one email, not WooCommerce\'s customer note too' );
		self::assertSame( 'Your graphic on order #' . $this->order->get_order_number() . ' is approved', $mails[0]['subject'] );
		self::assertStringContainsString( 'Your own graphic on Deck to print is approved and goes to print.', $mails[0]['body'] );
		self::assertStringContainsString( 'It adds 21 days to your order\'s lead time.', html_entity_decode( $mails[0]['body'], ENT_QUOTES ), 'the shop\'s lead days' );
		self::assertStringContainsString( 'Deck to print', $mails[0]['body'], 'with the order\'s details' );
		self::assertSame( array( array( 'cbuild_graphic_approved', array( $this->order->get_id(), $this->item ) ) ), $this->fired );
		self::assertStringContainsString( 'Approved for print.', $this->box() );
		self::assertStringNotContainsString( 'value="approve"', $this->box(), 'decided once' );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_decided', $this->sent( 'approve' ) );
	}

	public function test_a_refusal_refunds_the_deck_by_hand_where_the_gateway_cannot_then_tells_the_shopper_why(): void {
		$back = $this->sent( 'refuse', 1 );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=refuse', $back );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		self::assertSame( '80.00', wc_format_decimal( $order->get_total_refunded(), 2 ) );
		self::assertSame( 1, abs( $order->get_qty_refunded_for_item( $this->item ) ) );
		$refund = $order->get_refunds()[0];
		self::assertSame( 'The graphic is too low in resolution to print well on the deck.', $refund->get_reason() );
		self::assertFalse( $refund->get_refunded_payment(), 'the cheque gateway refunds nothing itself' );
		self::assertSame( 'refused', $this->review()['state'] );
		self::assertContains( 'The shop can\'t print your own graphic on Deck to print, and has refunded the deck. The graphic is too low in resolution to print well on the deck.', $this->notes( false ) );
		self::assertSame( array(), $this->notes( true ), 'the note is staff\'s: the email tells the shopper (D-2510)' );
		$ours = array_values( array_filter( $this->mails(), fn( array $mail ): bool => str_contains( $mail['subject'], 'can\'t print your graphic' ) ) );
		self::assertCount( 1, $ours );
		self::assertSame( 'The shop can\'t print your graphic on order #' . $this->order->get_order_number(), $ours[0]['subject'] );
		self::assertStringContainsString( 'and has refunded the deck. The graphic is too low in resolution to print well on the deck.', $ours[0]['body'] );
		self::assertCount( 2, $this->mails(), 'and WooCommerce\'s own refund email' );
		self::assertSame( 'cbuild_graphic_refused', $this->fired[0][0] ?? null );
		self::assertSame( array(), RefundingGateway::$refunds );
		self::assertFalse( as_has_scheduled_action( GraphicApproval::PRINT_JOB ), 'nothing prints' );
		self::assertContains( self::BY_HAND, $this->notes( false ), 'staff are told to pay it back' );
		self::assertNotContains( self::BY_HAND, $this->notes( true ), 'the shopper is not' );
	}

	public function test_a_refusal_refunds_through_a_gateway_that_refunds(): void {
		$this->ordered( 'cbuild_refunding' );
		$this->sent( 'refuse', 0 );
		self::assertSame( array( array( $this->order->get_id(), '80.00', 'The graphic uses art you don\'t own or have permission to print.' ) ), RefundingGateway::$refunds );
		self::assertSame( 'refused', $this->review()['state'] );
		self::assertNotContains( self::BY_HAND, $this->notes( false ), 'the gateway sent it' );
	}

	// D-2497: the deck's line alone, at its total and its tax; the other parts and the shipping are not refunded.
	public function test_a_refusal_refunds_the_decks_line_and_its_tax_and_nothing_else(): void {
		$rate = $this->taxed();
		$this->ordered( 'cheque', true );
		self::assertSame( '143.00', wc_format_decimal( $this->order->get_total(), 2 ), '80 and 40 and 10 shipping, each with 10 % tax' );
		$this->sent( 'refuse', 1 );
		$order = wc_get_order( $this->order->get_id() );
		self::assertInstanceOf( WC_Order::class, $order );
		self::assertSame( '88.00', wc_format_decimal( $order->get_total_refunded(), 2 ), 'the deck and its tax' );
		self::assertSame( '80.00', wc_format_decimal( $order->get_total_refunded_for_item( $this->item ), 2 ) );
		self::assertSame( '8.00', wc_format_decimal( $order->get_tax_refunded_for_item( $this->item, $rate ), 2 ) );
		foreach ( $order->get_items( array( 'line_item', 'shipping' ) ) as $id => $line ) {
			if ( $id !== $this->item ) {
				self::assertSame( 0.0, (float) $order->get_total_refunded_for_item( $id, $line->get_type() ), $line->get_name() . ' is not refunded' );
			}
		}
		self::assertNotSame( 'refunded', $order->get_status(), 'the order goes on' );
	}

	// D-2497: a deck partly refunded before, with some of its tax and marked returned, is refunded the rest of its
	// total and of its tax, and counted returned once.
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
		$this->sent( 'refuse', 1 );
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
		$this->as( 'customer' );
		self::assertSame( 403, $this->stopped( 'approve' ) );
		self::assertSame( 'pending', $this->review()['state'] );
		self::assertSame( array(), $this->fired );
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

	public function test_the_print_file_is_made_again_only_for_an_approved_line(): void {
		self::assertStringContainsString( GraphicReviewActions::SAID . '=cbuild_graphic_review_not_approved', $this->sent( 'again' ) );
		$this->sent( 'approve' );
		as_unschedule_all_actions( GraphicApproval::PRINT_JOB );
		self::assertStringContainsString( GraphicReviewActions::SAID . '=again', $this->sent( 'again' ) );
		self::assertTrue( as_has_scheduled_action( GraphicApproval::PRINT_JOB ) );
		self::assertStringContainsString( 'The print file is being made again.', $this->said( 'again' ) );
	}

	/**
	 * An order for a deck with a graphic on its line, its review waiting, paid with a gateway.
	 *
	 * @param string $gateway The gateway's ID.
	 */
	private function ordered( string $gateway, bool $whole = false ): void {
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
		$order->save();
		$item = $order->get_item( $this->item );
		self::assertInstanceOf( WC_Order_Item_Product::class, $item );
		$item->update_meta_data(
			GraphicLineKeys::LINE,
			array(
				'token'  => self::TOKEN,
				'kit'    => 1,
				'deck'   => $deck->get_id(),
				'at'     => '0,0,203200,0',
				'dpi'    => 300,
				'width'  => 215900,
				'length' => 812800,
			)
		);
		$item->update_meta_data( GraphicLineKeys::REVIEW, Review::pending()->toArray() );
		$item->save();
		$this->order = $order;
		if ( null === $this->service( GraphicStore::class )->find( self::TOKEN ) ) {
			$this->service( GraphicStore::class )->add( new Graphic( self::TOKEN, GraphicOwner::signedIn( 1 )->key, GraphicType::Png, 2400, 9600, 1000, new DateTimeImmutable( '2026-12-06 12:00:00' ), $order->get_id() ) );
		}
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
	 * Sign in as a new user with a role.
	 *
	 * @param string $role The role.
	 */
	private function as( string $role ): void {
		wp_set_current_user( (int) self::factory()->user->create( array( 'role' => $role ) ) );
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
			return 403;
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
		if ( null !== $reason ) {
			$_POST['reason'] = (string) $reason;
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
