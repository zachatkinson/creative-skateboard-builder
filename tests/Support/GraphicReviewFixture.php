<?php
/**
 * Staff's review of a shopper's graphic on the order: the order, its gateway, its mails and the forms staff send.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use Automattic\WooCommerce\Utilities\OrderUtil;
use CreativeBranding\SkateboardBuilder\Adapter\GraphicPosts;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\HoldingOrders;
use CreativeBranding\SkateboardBuilder\Order\GraphicOrderHooks;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewActions;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewBox;
use CreativeBranding\SkateboardBuilder\Order\GraphicReviewHooks;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\PrintTerms;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\DeckOrder;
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
 * Staff's review of a shopper's graphic on the order: the order, its gateway, its mails and the forms staff send.
 */
trait GraphicReviewFixture {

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
