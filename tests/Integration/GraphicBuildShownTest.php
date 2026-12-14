<?php
/**
 * A build with the shopper's own graphic, wherever it is shown after the review.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Frame;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Order\BuildBox;
use CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks;
use CreativeBranding\SkateboardBuilder\Order\GraphicOrderHooks;
use CreativeBranding\SkateboardBuilder\Order\TicketPage;
use CreativeBranding\SkateboardBuilder\Order\WorkshopHooks;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Service\OrderGraphics;
use CreativeBranding\SkateboardBuilder\Support\DeckLineKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles;
use CreativeBranding\SkateboardBuilder\Tests\Support\PlacesGraphics;
use DateTimeImmutable;
use DateTimeZone;
use WC_Email;
use WC_Order;
use WC_Order_Item_Product;

/**
 * #288 and the 1.10.0 walkthrough's D-1 to D-3 (D-2815 to D-2819). Once the shopper has confirmed the proof, no
 * picture of the build shows the stock deck: the cart's and the checkout's lines, the order's own page, the emails,
 * the Build box and the assembly ticket each show the graphic, from the one address the review's deck line and My
 * builds use (D-2502). The deck's order line says the graphic, the time it adds and the returns notice; the emails
 * say the time; and the workshop is told the deck is custom printed and where its review stands.
 */
final class GraphicBuildShownTest extends CartTestCase {

	use PlacesGraphics;

	/** The visitor's session token. */
	private const VISITOR = '0123456789abcdef0123456789abcdef';

	/** Their graphic. */
	private const TOKEN = 'cccccccccccccccccccccccccccccccc';

	public function set_up(): void {
		parent::set_up();
		require_once ABSPATH . 'wp-admin/includes/admin.php';
		add_filter( 'woocommerce_set_cookie_enabled', '__return_false' );
		wp_set_current_user( 0 );
		WC()->session->set( GraphicKeys::SESSION, self::VISITOR );
		WC()->session->set( GraphicKeys::PLACED, null );
		$this->offer( true );
		$this->takes( $this->parts['deck'] );
		$this->graphic( self::TOKEN, GraphicOwner::session( self::VISITOR )->key, 2550, 9600 );
		$kit = wc_get_product( $this->kit );
		self::assertNotFalse( $kit );
		KitDocuments::write(
			$kit,
			Options::META_KIT_ASSEMBLY,
			array(
				'schema_version' => 1,
				'default_on'     => true,
				'fee'            => '15',
				'lead_time'      => 'Two business days',
				'returns_notice' => 'An assembled board comes back as parts.',
			)
		);
		$kit->save();
		foreach ( array( CustomerOrderHooks::class, GraphicOrderHooks::class, WorkshopHooks::class ) as $hooks ) {
			$this->service( $hooks )->register();
		}
		$mailer = WC()->mailer();
		if ( false === has_action( 'woocommerce_email_order_details', array( $mailer, 'order_details' ) ) ) {
			$mailer->__construct();
		}
		update_option( 'woocommerce_ship_to_countries', 'disabled' );
		update_option( 'woocommerce_cheque_settings', array( 'enabled' => 'yes' ) );
		WC()->payment_gateways()->init();
	}

	public function tear_down(): void {
		global $wp_meta_boxes;
		$wp_meta_boxes = array(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- WordPress's own, emptied between tests.
		unset( $_GET['orders'], $_GET['_wpnonce'] );
		WC()->session->set( GraphicKeys::SESSION, null );
		WC()->session->set( GraphicKeys::PLACED, null );
		WC()->session->set( 'order_awaiting_payment', null );
		delete_option( 'woocommerce_ship_to_countries' );
		delete_option( 'woocommerce_cheque_settings' );
		WC()->payment_gateways()->init();
		$file = $this->service( GraphicFiles::class )->path( self::TOKEN . '-view.png' );
		if ( null !== $file && file_exists( $file ) ) {
			wp_delete_file( $file );
		}
		reset_phpmailer_instance();
		parent::tear_down();
	}

	public function test_the_carts_kit_line_and_deck_line_show_the_graphic_not_the_stock_deck(): void {
		$this->carted();
		foreach ( WC()->cart->get_cart() as $key => $line ) {
			$slot = $line[ Options::CART_SLOT ] ?? ( isset( $line[ Options::CART_BUILD ] ) ? 'kit' : '' );
			if ( ! in_array( $slot, array( 'kit', 'deck' ), true ) ) {
				continue;
			}
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as the classic cart and the mini cart fire it.
			$html = self::read( (string) apply_filters( 'woocommerce_cart_item_thumbnail', '<img src="https://shop.test/stock-deck.png" alt="">', $line, $key ) );
			self::assertStringContainsString( '/graphics/' . self::TOKEN, $html, 'the ' . $slot . ' line\'s classic thumbnail' );
			self::assertStringNotContainsString( 'stock-deck', $html );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as the Store API's cart item schema fires it.
			$images = apply_filters( 'woocommerce_store_api_cart_item_images', array( (object) array( 'id' => 9, 'src' => 'https://shop.test/stock-deck.png' ) ), $line, $key );
			self::assertIsArray( $images );
			self::assertCount( 1, $images );
			self::assertStringContainsString( '/graphics/' . self::TOKEN, self::read( (string) $images[0]->src ), 'the ' . $slot . ' line\'s Store API image' );
		}
	}

	public function test_the_order_page_shows_the_graphic_not_the_stock_picture(): void {
		$order = $this->ordered();
		ob_start();
		woocommerce_order_details_table( $order->get_id() );
		$html = self::read( (string) ob_get_clean() );
		self::assertMatchesRegularExpression( '#<img[^>]+src="[^"]*/graphics/' . self::TOKEN . '[^"]*size=view#', $html, 'the graphic under the kit\'s line' );
		self::assertStringNotContainsString( 'The build, as drawn', $html, 'no stock picture' );
	}

	public function test_the_emails_carry_the_graphic_inline(): void {
		$order = $this->ordered();
		$this->file();
		reset_phpmailer_instance();
		$email = WC()->mailer()->get_emails()['WC_Email_Customer_On_Hold_Order'] ?? null;
		self::assertInstanceOf( WC_Email::class, $email );
		$email->trigger( $order->get_id(), $order );
		$mailer = tests_retrieve_phpmailer_instance();
		$sent   = $mailer->get_sent();
		self::assertNotFalse( $sent );
		$body = html_entity_decode( (string) $sent->body, ENT_QUOTES );
		self::assertSame( 1, preg_match( '#<img[^>]+src="cid:([^"]+)"#', $body, $cid ), 'the graphic\'s picture, carried inline' );
		self::assertStringNotContainsString( '/graphics/', $body, 'no address a mail app can\'t open' );
		$inline = array_values( array_filter( $mailer->getAttachments(), static fn( array $one ): bool => 'inline' === $one[6] ) );
		self::assertCount( 1, $inline );
		self::assertSame( $cid[1], $inline[0][7] );
		$email->object = $order;
		self::assertStringNotContainsString( 'cid:', $email->get_content_plain() );
	}

	/**
	 * The 1.10.0 walkthrough's N2 (D-3132): the deck line's thumbnail passes through WooCommerce's `wp_kses_post()`,
	 * which took its `cid:` scheme off, so every mail app showed a broken image; and the inliner's `height:auto` with
	 * `max-width:100%` drew the kit line's 300 px graphic 262 by 1008, as tall as the art is, past its box. Each picture
	 * of the graphic is named by its inline part and given the art's own shape inside its box, so a mail app that sizes
	 * images by their width draws it in the box, and one that reads no `object-fit` draws it unstretched.
	 */
	public function test_the_emails_pictures_name_their_inline_part_and_keep_the_graphics_shape(): void {
		$order = $this->ordered();
		$this->file();
		reset_phpmailer_instance();
		$shown = static fn( array $args ): array => array( 'show_image' => true ) + $args;
		add_filter( 'woocommerce_email_order_items_args', $shown );
		$email = WC()->mailer()->get_emails()['WC_Email_Customer_On_Hold_Order'] ?? null;
		self::assertInstanceOf( WC_Email::class, $email );
		try {
			$email->trigger( $order->get_id(), $order );
		} finally {
			remove_filter( 'woocommerce_email_order_items_args', $shown );
		}
		$sent = tests_retrieve_phpmailer_instance()->get_sent();
		self::assertNotFalse( $sent );
		$tags   = new \WP_HTML_Tag_Processor( (string) $sent->body );
		$images = array();
		while ( $tags->next_tag(
			array(
				'tag_name'   => 'IMG',
				'class_name' => 'cbuild-email-graphic',
			)
		) ) {
			$images[] = array( (string) $tags->get_attribute( 'src' ), (int) $tags->get_attribute( 'width' ), (int) $tags->get_attribute( 'height' ) );
		}
		self::assertCount( 2, $images, 'the kit line\'s picture and the deck line\'s thumbnail' );
		self::assertSame( array_fill( 0, 2, 'cid:cbuild-graphic-' . self::TOKEN ), array_column( $images, 0 ), 'each named by its inline part' );
		$boxes = array();
		foreach ( $images as [ , $width, $height ] ) {
			// The graphic is 2550 by 9600: in a square box, as tall as the box and as wide as its shape gives.
			self::assertEqualsWithDelta( 2550 / 9600, $width / $height, 0.02, $width . ' by ' . $height );
			$boxes[] = $height;
		}
		sort( $boxes );
		self::assertSame( array( 48, 300 ), $boxes );
	}

	public function test_an_email_after_one_with_a_graphic_carries_none_of_it(): void {
		$order = $this->ordered();
		$this->file();
		$email = WC()->mailer()->get_emails()['WC_Email_Customer_On_Hold_Order'] ?? null;
		self::assertInstanceOf( WC_Email::class, $email );
		$email->object = $order;
		$email->get_content_html();
		reset_phpmailer_instance();
		wp_mail( 'shopper+2@example.com', 'Another', 'Another email.' );
		self::assertSame( array(), tests_retrieve_phpmailer_instance()->getAttachments(), 'a graphic drawn for an email never sent goes to no other' );
	}

	public function test_the_build_box_and_the_ticket_show_the_graphic_not_the_stock_picture(): void {
		$order = $this->ordered();
		wp_set_current_user( (int) self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$this->drawn();
		foreach ( array( 'box' => $this->box( $order ), 'ticket' => $this->ticket( $order ) ) as $where => $html ) {
			$html = self::read( $html );
			self::assertMatchesRegularExpression( '#<img[^>]+src="[^"]*/graphics/' . self::TOKEN . '#', $html, 'the ' . $where );
			self::assertStringNotContainsString( '<div class="cbuild-order__board"', $html, 'no stock picture in the ' . $where );
		}
	}

	/**
	 * The 1.11.0 audit's ALL-F-1 (D-3401): staff who edit orders without managing WooCommerce are let into the Build box
	 * and onto the ticket, and the graphic each shows asks on the order's behalf, so the route serves it to them as it
	 * does the review box's (D-2832).
	 */
	public function test_the_build_box_and_the_tickets_graphic_load_for_a_role_that_edits_orders_without_managing_woocommerce(): void {
		$order = $this->ordered();
		$this->file();
		add_role( 'cbuild_order_clerk', 'Order clerk', array_fill_keys( array( 'read', 'edit_shop_orders', 'edit_others_shop_orders', 'edit_published_shop_orders', 'edit_private_shop_orders', 'read_shop_order', 'read_private_shop_orders' ), true ) );
		try {
			wp_set_current_user( (int) self::factory()->user->create( array( 'role' => 'cbuild_order_clerk' ) ) );
			self::assertFalse( current_user_can( 'manage_woocommerce' ) );
			foreach ( array( 'box' => $this->box( $order ), 'ticket' => $this->ticket( $order ) ) as $where => $html ) {
				self::assertSame( 1, preg_match( '#<img[^>]+src="([^"]*/graphics/' . self::TOKEN . '[^"]*)"#', self::read( $html ), $img ), 'the ' . $where . ' shows the graphic' );
				parse_str( (string) wp_parse_url( $img[1], PHP_URL_QUERY ), $query );
				self::assertSame( (string) $order->get_id(), $query[ OrderGraphics::ORDER ] ?? null, 'the ' . $where . '\'s graphic asks on the order\'s behalf' );
				self::assertNotNull( $this->service( OrderGraphics::class )->served( self::TOKEN, (int) $query[ OrderGraphics::ORDER ], true ), 'and the route serves it to the ' . $where );
			}
		} finally {
			remove_role( 'cbuild_order_clerk' );
		}
	}

	public function test_the_orders_deck_line_says_the_graphic_the_days_it_adds_and_the_returns_notice(): void {
		$order = $this->ordered();
		ob_start();
		woocommerce_order_details_table( $order->get_id() );
		$page = self::words( (string) ob_get_clean() );
		$said = 'Your own graphic: Printed once the shop approves it. A one-off deck can\'t be returned unless it arrives faulty. Your own graphic adds 21 days, for the shop to check it and print the deck.';
		self::assertStringContainsString( $said, $page, 'the order received page and My account\'s view-order' );
		$email = WC()->mailer()->get_emails()['WC_Email_Customer_On_Hold_Order'] ?? null;
		self::assertInstanceOf( WC_Email::class, $email );
		$email->object = $order;
		self::assertStringContainsString( $said, self::words( $email->get_content_html() ), 'the HTML email' );
		self::assertStringContainsString( $said, self::words( $email->get_content_plain() ), 'the plain-text email' );
		// The order screen lists a line's own keys alone: the workshop reads the graphic in its boxes (D-2818).
		$deck = self::line( $order, 'deck' );
		self::assertSame( array(), array_filter( $deck->get_all_formatted_meta_data( '' ), static fn( object $meta ): bool => 'Your own graphic' === $meta->display_key ) );
	}

	/**
	 * The 1.10.0 walkthrough's N4 (D-3134): the plain-text email read "A one-off deck cant be returned". WooCommerce's
	 * clean-up of a plain-text email drops an entity it does not know (class-wc-email.php:216, :914), and the deck's
	 * line was escaped to `&#039;`. The email as it is sent, after the clean-up, keeps the apostrophe.
	 */
	public function test_the_plain_text_emails_deck_line_keeps_its_apostrophes(): void {
		$order = $this->ordered();
		$email = WC()->mailer()->get_emails()['WC_Email_Customer_On_Hold_Order'] ?? null;
		self::assertInstanceOf( WC_Email::class, $email );
		$type              = $email->email_type;
		$email->email_type = 'plain';
		$email->object     = $order;
		try {
			$sent = trim( (string) preg_replace( '/\s+/', ' ', $email->get_content() ) );
		} finally {
			$email->email_type = $type;
		}
		self::assertStringContainsString( 'Your own graphic: Printed once the shop approves it. A one-off deck can\'t be returned unless it arrives faulty.', $sent );
	}

	public function test_the_orders_deck_line_says_where_the_graphic_stands_once_staff_decide(): void {
		$order = $this->ordered();
		$deck  = self::line( $order, 'deck' );
		$at    = new DateTimeImmutable( '2026-12-10 12:00:00', new DateTimeZone( 'UTC' ) );
		$said  = static fn(): string => self::words( wc_display_item_meta( $deck, array( 'echo' => false ) ) );
		$deck->update_meta_data( GraphicLineKeys::REVIEW, Review::pending()->approve( 1, $at )?->toArray() );
		// The pre-audit walkthrough's defects 6 and 14 (D-3291): on hold, the order isn't paid, so printing waits for it, as
		// the approval email's lead says; and the days are the print's, as the check is done.
		self::assertStringContainsString( 'Your own graphic: The shop approved it. It goes to print once your payment is received. A one-off deck can\'t be returned unless it arrives faulty. Your own graphic adds 21 days, for the shop to print the deck.', $said() );
		$order->set_status( 'processing' );
		$order->save();
		self::assertStringContainsString( 'Your own graphic: The shop approved it, and it goes to print. A one-off deck can\'t be returned unless it arrives faulty. Your own graphic adds 21 days, for the shop to print the deck.', $said(), 'paid' );
		$deck->update_meta_data( GraphicLineKeys::REVIEW, Review::pending()->refuse( 'Not ours.', 1, $at )?->toArray() );
		self::assertStringContainsString( 'Your own graphic: The shop can\'t print it, and has refunded the deck.', $said() );
		self::assertStringNotContainsString( 'adds 21 days', $said(), 'a deck that isn\'t printed adds no days' );
	}

	/**
	 * The 1.11.0 audit's ALL-F-2 (D-3424): the deck's line says the days the checkout promised, kept on the line
	 * (D-3250), not the shop's setting as it is when the order is read. An order placed before 1.11.0 keeps none, and
	 * reads the setting.
	 */
	public function test_the_orders_deck_line_says_the_days_kept_at_checkout_after_the_setting_changes(): void {
		$order  = $this->ordered();
		$stored = get_option( Options::SETTINGS );
		update_option( Options::SETTINGS, array( 'graphic_lead_days' => 5 ) + ( is_array( $stored ) ? $stored : array() ) );
		$said = static fn( WC_Order_Item_Product $deck ): string => self::words( wc_display_item_meta( $deck, array( 'echo' => false ) ) );
		$deck = self::line( $order, 'deck' );
		self::assertSame( '21', $deck->get_meta( DeckLineKeys::LEAD_DAYS, true ), 'kept at checkout' );
		self::assertStringContainsString( 'Your own graphic adds 21 days', $said( $deck ), 'the days the shopper was promised' );
		self::assertStringNotContainsString( 'adds 5 days', $said( $deck ) );
		$deck->delete_meta_data( DeckLineKeys::LEAD_DAYS );
		self::assertStringContainsString( 'Your own graphic adds 5 days', $said( $deck ), 'an order placed before 1.11.0 reads the setting' );
	}

	// Cowork's 1.10.0 review, F9 (#351, D-3253): the days were said on the deck's line and again under the order's
	// details. They are said once, on the deck's line, which every email shows.
	public function test_the_emails_say_the_days_the_graphic_adds_once_on_the_decks_line(): void {
		$order = $this->ordered();
		$email = WC()->mailer()->get_emails()['WC_Email_Customer_On_Hold_Order'] ?? null;
		self::assertInstanceOf( WC_Email::class, $email );
		$email->object = $order;
		$notes         = 'Assembly time: Two business days An assembled board comes back as parts.';
		foreach ( array( 'the HTML email' => self::words( $email->get_content_html() ), 'the plain-text email' => self::words( $email->get_content_plain() ) ) as $where => $words ) {
			self::assertStringContainsString( $notes, $words, $where );
			self::assertSame( 1, substr_count( $words, 'Your own graphic adds 21 days, for the shop to check it and print the deck.' ), $where );
		}
		$deck = self::line( $order, 'deck' );
		$deck->update_meta_data( GraphicLineKeys::REVIEW, Review::pending()->refuse( 'Not ours.', 1, new DateTimeImmutable( '2026-12-10 12:00:00', new DateTimeZone( 'UTC' ) ) )?->toArray() );
		$deck->save();
		$fresh = wc_get_order( $order->get_id() );
		self::assertInstanceOf( WC_Order::class, $fresh );
		$email->object = $fresh;
		$after         = self::words( $email->get_content_html() );
		self::assertStringContainsString( 'Assembly time: Two business days An assembled board comes back as parts.', $after );
	}

	/**
	 * The 1.10.0 walkthrough's D-7 (D-3133): order 241, paid by cheque, a gateway that sends no refunds, then refused.
	 * The Your own graphic box said nothing was paid back and the shop pays the shopper, but the Build box, the ticket,
	 * the shopper's view-order and every email's deck line said the deck was refunded. Each says what happened.
	 */
	public function test_a_refusal_the_shop_pays_back_by_hand_is_said_so_wherever_the_deck_is_named(): void {
		$order = $this->ordered();
		wp_set_current_user( (int) self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$deck = self::line( $order, 'deck' );
		$deck->update_meta_data( GraphicLineKeys::REVIEW, Review::pending()->refuse( 'Not ours.', 1, new DateTimeImmutable( '2026-12-10 12:00:00', new DateTimeZone( 'UTC' ) ), true, true )?->toArray() );
		$deck->save();
		// The pre-audit walkthrough's defect 15 (D-3294): and the deck waits for the shopper's choice.
		$staff = 'The deck is custom printed with the shopper\'s own graphic. Refused. Nothing was paid back, as the payment method can\'t send refunds. Pay the shopper back yourself, then mark it paid back. The deck waits for the shopper to choose one of the shop\'s decks or order another graphic.';
		foreach ( array( 'box' => $this->box( $order ), 'ticket' => $this->ticket( $order ) ) as $where => $html ) {
			self::assertStringContainsString( $staff, self::words( $html ), 'the ' . $where );
			self::assertStringNotContainsString( 'the deck refunded', self::words( $html ), 'the ' . $where );
		}
		$fresh = wc_get_order( $order->get_id() );
		self::assertInstanceOf( WC_Order::class, $fresh );
		$shopper = 'Your own graphic: The shop can\'t print it, and will pay you back for the deck.';
		ob_start();
		woocommerce_order_details_table( $fresh->get_id() );
		$said = array( 'the order received page and My account\'s view-order' => self::words( (string) ob_get_clean() ) );
		foreach ( array( 'WC_Email_Customer_On_Hold_Order', 'WC_Email_Customer_Processing_Order', 'WC_Email_Customer_Completed_Order', 'WC_Email_New_Order' ) as $class ) {
			$email = WC()->mailer()->get_emails()[ $class ] ?? null;
			self::assertInstanceOf( WC_Email::class, $email );
			$email->object                = $fresh;
			$said[ $class . ' as HTML' ]  = self::words( $email->get_content_html() );
			$said[ $class . ' as text' ]  = self::words( $email->get_content_plain() );
		}
		foreach ( $said as $where => $words ) {
			self::assertStringContainsString( $shopper, $words, $where );
			self::assertStringNotContainsString( 'has refunded the deck', $words, $where );
		}
		// #331 (D-3176): once staff mark it paid back, the box and the ticket say when, and stop asking; the shopper's
		// line says the deck is refunded, as WooCommerce's refund now says.
		$deck = self::line( wc_get_order( $order->get_id() ) ?: $order, 'deck' );
		$deck->update_meta_data( '_cbuild_graphic_paid_back', array( 'by' => 1, 'at' => '2026-12-12 15:00:00' ) );
		$deck->save();
		$paid = 'The deck is custom printed with the shopper\'s own graphic. Refused. Paid back on December 12, 2026.';
		foreach ( array( 'box' => $this->box( $order ), 'ticket' => $this->ticket( $order ) ) as $where => $html ) {
			self::assertStringContainsString( $paid, self::words( $html ), 'the ' . $where . ', marked' );
			self::assertStringNotContainsString( 'Pay the shopper back yourself', self::words( $html ), 'the ' . $where . ', marked' );
		}
		ob_start();
		woocommerce_order_details_table( $order->get_id() );
		self::assertStringContainsString( 'Your own graphic: The shop can\'t print it, and has refunded the deck.', self::words( (string) ob_get_clean() ), 'the shopper\'s line, marked' );
	}

	/**
	 * The 1.10.0 walkthrough's D-4 remainder (D-3135): a deck sold alone, from a kit with the deck required and the rest
	 * optional, was "1 board, not assembled. The parts ship as they are." in the Build box and on the ticket. It is a
	 * deck, as the shopper read it (D-2825), with nothing to assemble.
	 */
	public function test_the_build_box_and_the_ticket_say_a_deck_sold_alone_is_a_deck(): void {
		$kit   = wc_get_product( $this->kit );
		self::assertNotFalse( $kit );
		$slots = KitDocuments::read( $kit, Options::META_KIT_SLOTS );
		self::assertIsArray( $slots );
		self::assertIsArray( $slots['slots'] );
		foreach ( $slots['slots'] as $at => $slot ) {
			self::assertIsArray( $slot );
			$slots['slots'][ $at ]['required'] = 'deck' === $slot['key'];
		}
		KitDocuments::write( $kit, Options::META_KIT_SLOTS, $slots );
		$kit->save();
		$order = $this->ordered( array( 'deck' => $this->picks()['deck'] ) );
		wp_set_current_user( (int) self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		foreach ( array( 'box' => $this->box( $order ), 'ticket' => $this->ticket( $order ) ) as $where => $html ) {
			$words = self::words( $html );
			self::assertStringContainsString( '1 deck, sold on its own, with nothing to assemble.', $words, 'the ' . $where );
			self::assertStringNotContainsString( 'The parts ship as they are.', $words, 'the ' . $where );
		}
	}

	public function test_the_build_box_and_the_ticket_say_the_deck_is_custom_printed_and_where_its_review_stands(): void {
		$order = $this->ordered();
		wp_set_current_user( (int) self::factory()->user->create( array( 'role' => 'shop_manager' ) ) );
		$deck  = self::line( $order, 'deck' );
		$at    = new DateTimeImmutable( '2026-12-10 12:00:00', new DateTimeZone( 'UTC' ) );
		$steps = array(
			'The deck is custom printed with the shopper\'s own graphic. Waiting for approval. Nothing prints until you approve it.' => static function (): void {},
			'The deck is custom printed with the shopper\'s own graphic. Approved for print. Its print file isn\'t made yet.'        => static function () use ( $deck, $at ): void {
				$deck->update_meta_data( GraphicLineKeys::REVIEW, Review::pending()->approve( 1, $at )?->toArray() );
			},
			'The deck is custom printed with the shopper\'s own graphic. Approved for print. Its print file is made.'               => static function () use ( $deck ): void {
				$deck->update_meta_data( GraphicLineKeys::PRINT, self::TOKEN . '.print.' . $deck->get_id() . '.png' );
			},
			'The deck is custom printed with the shopper\'s own graphic. Refused, and the deck refunded.'                           => static function () use ( $deck, $at ): void {
				$deck->update_meta_data( GraphicLineKeys::REVIEW, Review::pending()->refuse( 'Not ours.', 1, $at )?->toArray() );
			},
		);
		foreach ( $steps as $said => $step ) {
			$step();
			$deck->save();
			foreach ( array( 'box' => $this->box( $order ), 'ticket' => $this->ticket( $order ) ) as $where => $html ) {
				self::assertStringContainsString( $said, self::words( $html ), 'the ' . $where );
			}
		}
	}

	/**
	 * The usual build, its graphic placed and confirmed, in the cart.
	 *
	 * @param array<string, int>|null $picks The picks, or null for the whole build.
	 */
	private function carted( ?array $picks = null ): void {
		$this->service( ArtPlacing::class )->place( $this->kit, $this->parts['deck'], self::TOKEN, Frame::Fit );
		$added = $this->store(
			array(
				'id'     => $this->kit,
				'cbuild' => array(
					'picks'  => $picks ?? $this->picks(),
					'proof'  => true,
					'rights' => true,
				),
			)
		);
		self::assertSame( 201, $added->get_status(), (string) wp_json_encode( $added->get_data() ) );
	}

	/**
	 * The build ordered by the classic checkout.
	 *
	 * @param array<string, int>|null $picks The picks, or null for the whole build.
	 */
	private function ordered( ?array $picks = null ): WC_Order {
		$this->carted( $picks );
		$id = WC()->checkout()->create_order(
			array(
				'billing_first_name' => 'Sam',
				'billing_last_name'  => 'Shopper',
				'billing_email'      => 'shopper+1@example.com',
				'payment_method'     => 'cheque',
			)
		);
		self::assertIsInt( $id, is_wp_error( $id ) ? $id->get_error_message() : '' );
		WC()->cart->empty_cart();
		$order = wc_get_order( $id );
		self::assertInstanceOf( WC_Order::class, $order );
		$order->set_status( 'on-hold' );
		$order->save();
		return $order;
	}

	/**
	 * The deck drawn by a layer image, so a build without a graphic shows the board's picture.
	 */
	private function drawn(): void {
		$deck = wc_get_product( $this->parts['deck'] );
		self::assertNotFalse( $deck );
		$deck->update_meta_data( Options::META_LAYER, (string) LayerFiles::attachment( 420, 1626 ) );
		$deck->save();
	}

	/**
	 * The graphic's display copy in the private folder, as an upload saves it.
	 */
	private function file(): void {
		$graphic = $this->service( GraphicStore::class )->find( self::TOKEN );
		self::assertNotNull( $graphic );
		$path = $this->service( GraphicFiles::class )->path( self::TOKEN . '-view.png' );
		self::assertIsString( $path );
		$image = imagecreatetruecolor( 60, 220 );
		self::assertNotFalse( $image );
		imagepng( $image, $path );
	}

	/**
	 * Markup with its entities and its addresses' escapes read, so an address reads the same with pretty permalinks or
	 * without (`?rest_route=%2Fcbuild%2Fv1%2Fgraphics%2F…`).
	 *
	 * @param string $html The markup.
	 */
	private static function read( string $html ): string {
		return rawurldecode( html_entity_decode( $html, ENT_QUOTES ) );
	}

	/**
	 * Markup's words alone, each run of space as one.
	 *
	 * @param string $html The markup, or plain text.
	 */
	private static function words( string $html ): string {
		return trim( (string) preg_replace( '/\s+/', ' ', html_entity_decode( (string) preg_replace( '/<[^>]+>/', ' ', $html ), ENT_QUOTES ) ) );
	}

	/**
	 * A line of the order, by its slot.
	 *
	 * @param WC_Order $order The order.
	 * @param string   $slot  The slot.
	 */
	private static function line( WC_Order $order, string $slot ): WC_Order_Item_Product {
		foreach ( $order->get_items() as $item ) {
			if ( $item instanceof WC_Order_Item_Product && $slot === $item->get_meta( Options::ORDER_SLOT ) ) {
				return $item;
			}
		}
		self::fail( 'No ' . $slot . ' line on the order.' );
	}

	/**
	 * The Build box, as the order's screen draws it.
	 *
	 * @param WC_Order $order The order.
	 */
	private function box( WC_Order $order ): string {
		$fresh = wc_get_order( $order->get_id() );
		self::assertInstanceOf( WC_Order::class, $fresh );
		ob_start();
		$this->service( BuildBox::class )->render( $fresh );
		return (string) ob_get_clean();
	}

	/**
	 * The order's assembly ticket, as admin-post.php runs it.
	 *
	 * @param WC_Order $order The order.
	 */
	private function ticket( WC_Order $order ): string {
		$_GET['orders']   = (string) $order->get_id();
		$_GET['_wpnonce'] = wp_create_nonce( TicketPage::ACTION );
		$queues           = array( wp_styles(), wp_scripts() );
		foreach ( array( 'wp_styles', 'wp_scripts' ) as $at => $queue ) {
			$GLOBALS[ $queue ]       = clone $queues[ $at ];
			$GLOBALS[ $queue ]->done = array();
		}
		ob_start();
		try {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WordPress's own, as admin-post.php fires it.
			do_action( 'admin_post_' . TicketPage::ACTION );
		} finally {
			$page = (string) ob_get_clean();
			[ $GLOBALS['wp_styles'], $GLOBALS['wp_scripts'] ] = $queues;
		}
		return $page;
	}
}
