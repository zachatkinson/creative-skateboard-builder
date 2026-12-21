<?php
/**
 * The graphic's three emails, WooCommerce's own kind.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Order\Email\GraphicApprovedEmail;
use CreativeBranding\SkateboardBuilder\Order\Email\GraphicRefusedEmail;
use CreativeBranding\SkateboardBuilder\Order\Email\GraphicWaitingEmail;
use CreativeBranding\SkateboardBuilder\Tests\Support\DeckOrder;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Email;
use WC_Order;
use WC_Order_Item_Product;

/**
 * Spec: the emails (M20's plan, D-2510). Three `WC_Email`s through `woocommerce_email_classes`, each on and off and
 * worded at WooCommerce > Settings > Emails: "Graphic approved" and "Graphic refused" to the shopper, and "Graphic
 * waiting for approval" to the shop once, when an order with a graphic is placed. The approval's and the refusal's are
 * held in the `GraphicReview*Test` classes, which take the decisions.
 */
final class GraphicEmailsTest extends IntegrationTestCase {

	private const string TOKEN = 'ffffffffffffffffffffffffffffffff';

	public function tear_down(): void {
		delete_option( 'woocommerce_cbuild_graphic_waiting_settings' );
		delete_option( 'woocommerce_cbuild_graphic_refused_settings' );
		parent::tear_down();
	}

	public function test_the_three_are_woocommerces_emails_each_worded_and_turned_on_or_off_in_its_settings(): void {
		self::freshMailer();
		$expected = array(
			'cbuild_graphic_approved' => array( 'Graphic approved', true, GraphicApprovedEmail::class ),
			'cbuild_graphic_refused'  => array( 'Graphic refused', true, GraphicRefusedEmail::class ),
			'cbuild_graphic_waiting'  => array( 'Graphic waiting for approval', false, GraphicWaitingEmail::class ),
		);
		foreach ( $expected as $id => [ $title, $customer, $class ] ) {
			$email = $this->email( $id );
			self::assertInstanceOf( $class, $email, $id . ' is the plugin\'s own' );
			self::assertSame( array( $title, $customer, true ), array( $email->get_title(), $email->is_customer_email(), $email->is_enabled() ), $id );
			$fields = array_keys( $email->get_form_fields() );
			foreach ( array( 'enabled', 'subject', 'heading', 'additional_content', 'email_type' ) as $field ) {
				self::assertContains( $field, $fields, $id . ' sets its ' . $field );
			}
			self::assertSame( ! $customer, in_array( 'recipient', $fields, true ), $id . ': the shop\'s alone names its recipients' );
			self::assertNotSame( '', $email->get_description(), $id . ' says when it goes' );
		}
	}


	// Cowork's 1.12.0 review, #385 (D-3843): WooCommerce shows an email's screen where the key it was added under,
	// lowercased, is the section (`WC_Settings_Emails::output()`), and the list's Manage link and the request give the
	// section through `sanitize_title()`, which drops a class name's backslashes. Under their class names no screen
	// matched, and each showed no fields. Each is opened as the list links it, and shows its fields.
	public function test_each_opens_from_the_email_list_with_its_fields(): void {
		global $current_section;
		self::freshMailer();
		require_once WC_ABSPATH . 'includes/admin/class-wc-admin-settings.php';
		require_once WC_ABSPATH . 'includes/admin/settings/class-wc-settings-page.php';
		require_once WC_ABSPATH . 'includes/admin/settings/class-wc-settings-emails.php';
		$was = $current_section;
		try {
			foreach ( array( 'cbuild_graphic_approved', 'cbuild_graphic_refused', 'cbuild_graphic_waiting' ) as $id ) {
				$key = array_search( $this->email( $id ), WC()->mailer()->get_emails(), true );
				self::assertIsString( $key, $id );
				// As the list's Manage link gives it, and WooCommerce reads it from the request.
				$current_section = sanitize_title( strtolower( $key ) );
				ob_start();
				( new \WC_Settings_Emails() )->output();
				$shown = (string) ob_get_clean();
				foreach ( array( 'enabled', 'subject', 'heading', 'email_type' ) as $field ) {
					self::assertStringContainsString( 'woocommerce_' . $id . '_' . $field, $shown, $id . ' shows its ' . $field );
				}
			}
		} finally {
			$current_section = $was;
		}
	}

	public function test_an_order_with_a_graphic_tells_the_shop_once_when_it_is_placed(): void {
		self::freshMailer();
		$order = $this->ordered( true );
		self::assertSame( array(), $this->mails(), 'nothing while it waits for payment' );
		$order->update_status( 'processing' );
		$mails = $this->mails();
		self::assertCount( 1, $mails );
		self::assertSame( get_option( 'admin_email' ), $mails[0]['to'] );
		self::assertSame( '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . ']: A graphic to approve on order #' . $order->get_order_number(), $mails[0]['subject'] );
		self::assertStringContainsString( 'Order #' . $order->get_order_number() . ' has 1 graphic to approve or refuse before it prints.', $mails[0]['body'] );
		self::assertStringContainsString( 'href="' . $order->get_edit_order_url() . '"', html_entity_decode( $mails[0]['body'] ), 'with a link to the order' );
		self::assertStringContainsString( 'Deck to print', $mails[0]['body'], 'with the order\'s details' );
		reset_phpmailer_instance();
		$order->update_status( 'failed' );
		$order->update_status( 'processing' );
		self::assertSame( array(), $this->mails(), 'once' );
	}

	// Cowork's 1.12.0 review, #389 (D-3846): the subject and heading said "A graphic" above "has 2 graphics". They follow
	// the count, as the opening sentence does.
	public function test_the_subject_and_heading_follow_the_count_of_graphics(): void {
		self::freshMailer();
		$order = $this->ordered( true, 2 );
		$order->update_status( 'processing' );
		$mails = $this->mails();
		self::assertCount( 1, $mails );
		self::assertSame( '[' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . ']: 2 graphics to approve on order #' . $order->get_order_number(), $mails[0]['subject'] );
		self::assertStringContainsString( '2 graphics to approve</h1>', $mails[0]['body'], 'the heading' );
		self::assertStringContainsString( 'Order #' . $order->get_order_number() . ' has 2 graphics to approve or refuse before they print.', $mails[0]['body'] );
	}

	public function test_an_order_without_a_graphic_tells_the_shop_nothing(): void {
		self::freshMailer();
		$this->ordered( false )->update_status( 'processing' );
		self::assertSame( array(), $this->mails() );
	}

	public function test_as_plain_text_it_says_the_same_with_the_orders_address(): void {
		update_option( 'woocommerce_cbuild_graphic_waiting_settings', array( 'email_type' => 'plain' ) );
		self::freshMailer();
		$order = $this->ordered( true );
		$order->update_status( 'processing' );
		$body = $this->mails()[0]['body'] ?? '';
		self::assertStringStartsWith( 'A graphic to approve', $body, 'the heading first' );
		self::assertStringContainsString( 'Order #' . $order->get_order_number() . ' has 1 graphic to approve or refuse before it prints.', $body );
		self::assertStringContainsString( "Open the order\n" . $order->get_edit_order_url(), html_entity_decode( $body ), 'the link\'s words, then its address' );
		self::assertStringNotContainsString( '<p>', $body );
	}

	// The 1.12.0 diff audit (D-3760): the plain template ran its words through esc_html(), so "can't" became "can&#039;t",
	// and WooCommerce's plain-text pass drops an entity it doesn't know, so the plain and multipart refusal read "cant".
	public function test_as_plain_text_an_apostrophe_is_kept(): void {
		update_option( 'woocommerce_cbuild_graphic_refused_settings', array( 'email_type' => 'plain' ) );
		self::freshMailer();
		$order = $this->ordered( true );
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, as above.
		do_action( 'cbuild_graphic_refused_notification', $order->get_id(), array_key_first( $order->get_items() ), 'We can\'t print a photo we don\'t own.' );
		$body = $this->mails()[0]['body'] ?? '';
		// WooCommerce wraps plain text at 70 characters.
		$flat = (string) preg_replace( '/\s+/', ' ', $body );
		self::assertStringStartsWith( 'Your graphic can\'t be printed', $body, 'the heading' );
		self::assertStringContainsString( 'The shop can\'t print your graphic', $flat, 'the email\'s own words' );
		self::assertStringContainsString( 'We can\'t print a photo we don\'t own.', $flat, 'the shop\'s reason' );
		self::assertStringNotContainsString( 'cant', $body );
		self::assertStringNotContainsString( '&#', $body );
	}

	public function test_an_email_turned_off_is_not_sent(): void {
		update_option( 'woocommerce_cbuild_graphic_waiting_settings', array( 'enabled' => 'no' ) );
		self::freshMailer();
		$this->ordered( true )->update_status( 'processing' );
		self::assertSame( array(), $this->mails() );
	}

	public function test_the_shoppers_two_emails_turned_off_are_not_sent(): void {
		// A4's audit, F15 (D-2695): the approved and the refused email, each turned off in its settings.
		$order = $this->ordered( true );
		$item  = array_key_first( $order->get_items() );
		$send  = static function () use ( $order, $item ): void {
			foreach ( array( 'approved', 'refused' ) as $email ) {
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- as above.
				do_action( 'cbuild_graphic_' . $email . '_notification', $order->get_id(), $item, 'Our own words.' );
			}
		};
		// Sent while on, by the same path: without it, silence below proved nothing (the 1.11.0 audit's ALL-L2-11).
		$this->turned( 'yes' );
		self::freshMailer();
		$send();
		self::assertCount( 2, $this->mails(), 'both sent while on' );
		reset_phpmailer_instance();
		$this->turned( 'no' );
		self::freshMailer();
		$send();
		self::assertSame( array(), $this->mails() );
	}

	/**
	 * Turns the approved and the refused email on or off, as their settings save it. Each email reads whether it is on
	 * when WooCommerce builds it, once a request, so each is read again here.
	 *
	 * @param string $enabled 'yes' or 'no'.
	 */
	private function turned( string $enabled ): void {
		foreach ( array( 'approved', 'refused' ) as $name ) {
			update_option( 'woocommerce_cbuild_graphic_' . $name . '_settings', array( 'enabled' => $enabled ) );
			$email = $this->email( 'cbuild_graphic_' . $name );
			$email->init_settings();
			$email->enabled = $email->get_option( 'enabled' );
		}
	}

	/**
	 * One of WooCommerce's emails, by its ID.
	 *
	 * @param string $id The email's ID.
	 */
	private function email( string $id ): WC_Email {
		foreach ( WC()->mailer()->get_emails() as $email ) {
			if ( $email->id === $id ) {
				return $email;
			}
		}
		self::fail( $id . ' is not one of WooCommerce\'s emails.' );
	}

	/**
	 * An order waiting for payment, with a deck line carrying a graphic, or not.
	 *
	 * @param bool $graphic Whether the deck carries one.
	 */
	private function ordered( bool $graphic, int $decks = 1 ): WC_Order {
		$deck  = DeckOrder::deck();
		$order = wc_create_order();
		$ids   = array();
		for ( $each = 0; $each < $decks; $each++ ) {
			$ids[] = (int) $order->add_product( $deck, 1 );
		}
		$order->set_billing_email( 'shopper+3@example.com' );
		$order->calculate_totals();
		$order->save();
		foreach ( $ids as $id ) {
			$item = $order->get_item( $id );
			self::assertInstanceOf( WC_Order_Item_Product::class, $item );
			if ( $graphic ) {
				DeckOrder::carries( $item, self::TOKEN, $deck->get_id() );
			}
		}
		$saved = wc_get_order( $order->get_id() );
		self::assertInstanceOf( WC_Order::class, $saved );
		return $saved;
	}

	/**
	 * The shop's emails about a graphic sent in this test, not WooCommerce's New order: each one's first recipient,
	 * subject and body.
	 *
	 * @return list<array{to: string, subject: string, body: string}>
	 */
	private function mails(): array {
		$mails = array();
		foreach ( tests_retrieve_phpmailer_instance()->mock_sent as $sent ) {
			if ( ! str_contains( (string) $sent['subject'], 'graphic' ) ) {
				continue;
			}
			$mails[] = array(
				'to'      => (string) ( $sent['to'][0][0] ?? '' ),
				'subject' => (string) $sent['subject'],
				'body'    => str_replace( "\r\n", "\n", (string) $sent['body'] ),
			);
		}
		return $mails;
	}
}
