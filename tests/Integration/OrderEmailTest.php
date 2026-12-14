<?php
/**
 * A build in the customer's order emails.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Tests\Support\CartTestCase;
use WC_Email;
use WC_Order;
use CreativeBranding\SkateboardBuilder\Tests\Support\InFrench;
use CreativeBranding\SkateboardBuilder\Adapter\KitDocuments;

/**
 * Roadmap, milestone 8: "the composed picture in the HTML emails, with the build's description as its alt text, and
 * the description alone in plain-text emails; the lead time and the returns notice in the emails, read from the kit
 * item's snapshot"; both of WooCommerce's HTML layouts.
 */
final class OrderEmailTest extends CartTestCase {

	public function set_up(): void {
		parent::set_up();
		$kit = wc_get_product( $this->kit );
		KitDocuments::write(
			$kit,
			Options::META_KIT_ASSEMBLY,
			array(
				'schema_version' => 1,
				'default_on'     => false,
				'fee'            => '15',
				'lead_time'      => 'Assembled builds ship in 3 days.',
				'returns_notice' => 'An assembled board comes back as a whole.',
			)
		);
		$kit->save();
		$this->service( CustomerOrderHooks::class )->register();
		// WooCommerce makes its mailer once, and hooks the order's details on in its constructor
		// (includes/class-wc-emails.php:239, :246);
		// the suite puts the hooks back as they were before each test, so a mailer made in an earlier test has lost
		// them.
		// The 1.10.0 audit's ALL-P-10 (D-3278): the suite's one way to make it again, where its constructor was called on
		// the instance and added its hooks twice where they were not lost.
		self::freshMailer();
		update_option( 'woocommerce_ship_to_countries', 'disabled' );
		update_option( 'woocommerce_cheque_settings', array( 'enabled' => 'yes' ) );
		WC()->payment_gateways()->init();
	}

	public function tear_down(): void {
		as_unschedule_all_actions( Options::JOB_COMPOSE_PICTURE, array(), Options::QUEUE_GROUP );
		foreach ( (array) glob( wp_get_upload_dir()['basedir'] . '/' . \CreativeBranding\SkateboardBuilder\Adapter\WpPictureFiles::FOLDER . '/*' ) as $file ) {
			wp_delete_file( (string) $file );
		}
		delete_option( 'woocommerce_feature_email_improvements_enabled' );
		delete_option( 'woocommerce_ship_to_countries' );
		delete_option( 'woocommerce_cheque_settings' );
		WC()->payment_gateways()->init();
		WC()->session->set( 'order_awaiting_payment', null );
		parent::tear_down();
	}

	/**
	 * An order of the usual build, assembled or not, by the classic checkout.
	 */
	private function order( bool $assembly ): WC_Order {
		$response = $this->store(
			array(
				'id'       => $this->kit,
				'quantity' => 1,
				'cbuild'   => array(
					'picks'    => $this->picks(),
					'assembly' => $assembly,
				),
			)
		);
		self::assertSame( 201, $response->get_status() );
		$id = WC()->checkout()->create_order(
			array(
				'billing_first_name' => 'Sam',
				'billing_last_name'  => 'Shopper',
				'billing_email'      => 'shopper+1@example.com',
				'payment_method'     => 'cheque',
			)
		);
		self::assertIsInt( $id );
		$order = wc_get_order( $id );
		self::assertInstanceOf( WC_Order::class, $order );
		return $order;
	}

	/**
	 * The customer's processing email for the order, as HTML or plain text.
	 */
	private static function email( WC_Order $order, bool $plain ): string {
		$email = WC()->mailer()->get_emails()['WC_Email_Customer_Processing_Order'] ?? null;
		self::assertInstanceOf( WC_Email::class, $email );
		$email->object = $order;
		return $plain ? $email->get_content_plain() : $email->get_content_html();
	}

	/**
	 * CI's HPOS sync leg on f7f23ac9 (D-3415): where the mailer the suite began with kept its hooks, `freshMailer()` left
	 * them on beside the new mailer's, so the order's details, and the notes after them, were said twice. A mailer made
	 * again within a test stands for it on every leg.
	 */
	public function test_the_mailer_made_again_hooks_the_orders_details_once(): void {
		self::freshMailer();
		$hooked = 0;
		foreach ( $GLOBALS['wp_filter']['woocommerce_email_order_details']->callbacks ?? array() as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$hooked += is_array( $callback['function'] ) && $callback['function'][0] instanceof \WC_Emails && 'order_details' === $callback['function'][1] ? 1 : 0;
			}
		}
		self::assertSame( 1, $hooked );
	}

	public function test_a_plain_text_email_says_the_build_in_words_and_its_lead_time_and_notice_once(): void {
		$order = $this->order( true );
		$text  = self::email( $order, true );
		self::assertStringContainsString( 'The build: Deck: Deck', $text );
		self::assertSame( 1, substr_count( $text, 'Assembly time: Assembled builds ship in 3 days.' ), 'after its label, as the review says it (WALK-2)' );
		self::assertSame( 1, substr_count( $text, 'An assembled board comes back as a whole.' ) );
		self::assertStringNotContainsString( '<img', $text );
	}

	/**
	 * The options audit's E2 (D-596): the shop's own new-order email keeps the lead time, the promise the workshop
	 * keeps, and leaves out the returns notice, which is said to the shopper.
	 */
	public function test_the_shops_own_email_keeps_the_lead_time_and_leaves_out_the_returns_notice(): void {
		$order = $this->order( true );
		$email = WC()->mailer()->get_emails()['WC_Email_New_Order'] ?? null;
		self::assertInstanceOf( WC_Email::class, $email );
		$email->object = $order;
		foreach ( array( 'html' => $email->get_content_html(), 'plain' => $email->get_content_plain() ) as $form => $body ) {
			self::assertSame( 1, substr_count( $body, 'Assembly time: Assembled builds ship in 3 days.' ), $form . ': the lead time, after its label' );
			self::assertStringNotContainsString( 'An assembled board comes back as a whole.', $body, $form . ': no returns notice' );
		}
		// The shopper's still says both.
		$html = self::email( $order, false );
		self::assertStringContainsString( '<p>Assembly time: Assembled builds ship in 3 days.</p>', $html );
		self::assertStringContainsString( 'An assembled board comes back as a whole.', $html );
	}

	public function test_both_html_layouts_show_the_picture_with_a_short_alt_as_the_parts_follow(): void {
		$order = $this->order( true );
		$kit   = null;
		foreach ( $order->get_items() as $item ) {
			if ( Options::ROLE_KIT === $item->get_meta( Options::ORDER_ROLE ) ) {
				$kit = $item;
			}
		}
		self::assertNotNull( $kit );
		// A deck with a layer image, so there is a board to draw (as CartPictureTest).
		$deck = wc_get_product( $this->parts['deck'] );
		$deck->update_meta_data( Options::META_LAYER, (string) \CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles::attachment( 420, 1626 ) );
		$deck->save();
		$pictures = $this->service( ComposedPictures::class );
		$picks    = $this->picks();
		self::assertGreaterThan( 0, $pictures->compose( $this->kit, $picks ), 'GD draws the picture here' );
		foreach ( array( 'no', 'yes' ) as $improved ) {
			update_option( 'woocommerce_feature_email_improvements_enabled', $improved );
			$html = self::email( $order, false );
			// Cowork's 0.8.0 review, F4: the parts are listed under the picture, so its alt says what it is and no more.
			self::assertMatchesRegularExpression( '/<img src="[^"]+" alt="The build, as drawn" width="300" height="300"/', $html, 'layout ' . $improved );
			self::assertStringNotContainsString( 'alt="The build: ', $html, 'layout ' . $improved );
			self::assertSame( 1, substr_count( $html, 'Assembled builds ship in 3 days.' ), 'layout ' . $improved );
			self::assertStringContainsString( 'cbuild-order-part', $html, 'parts marked as under their kit' );
		}

		// The options audit's E1 (D-600): `cbuild_email_picture` leaves the picture out of an email, asked with the
		// order and the email's ID; an email it is not refused in keeps it.
		$asked = array();
		$off   = static function ( mixed $show, mixed $sold, mixed $email ) use ( &$asked ): bool {
			$asked[] = array( $show, $sold instanceof WC_Order ? $sold->get_id() : null, $email );
			return 'customer_processing_order' !== $email;
		};
		add_filter( 'cbuild_email_picture', $off, 10, 3 );
		$html  = self::email( $order, false );
		$admin = WC()->mailer()->get_emails()['WC_Email_New_Order'] ?? null;
		self::assertInstanceOf( WC_Email::class, $admin );
		$admin->object = $order;
		$shop          = $admin->get_content_html();
		remove_filter( 'cbuild_email_picture', $off, 10 );
		self::assertStringNotContainsString( 'alt="The build, as drawn"', $html, 'the shopper\'s email, refused' );
		self::assertStringContainsString( 'cbuild-order-part', $html, 'its parts still listed' );
		self::assertStringContainsString( 'alt="The build, as drawn"', $shop, 'the shop\'s, not refused' );
		self::assertContains( array( true, $order->get_id(), 'customer_processing_order' ), $asked );
		self::assertContains( array( true, $order->get_id(), 'new_order' ), $asked );
	}

	// Cowork's review of 0.9.0, F4 (#69): a kit has no photo of its own, and its line showed WooCommerce's placeholder,
	// alt "Placeholder", just above the build's picture.
	public function test_a_kits_line_with_no_photo_has_no_placeholder_and_a_part_keeps_its_own(): void {
		$order = $this->order( true );
		$lines = array();
		foreach ( $order->get_items() as $item ) {
			$lines[ (string) $item->get_meta( Options::ORDER_ROLE ) ][] = $item;
		}
		$placeholder = wc_placeholder_img();
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own.
		self::assertSame( '', apply_filters( 'woocommerce_order_item_thumbnail', $placeholder, $lines[ Options::ROLE_KIT ][0] ), 'the build\'s picture follows it' );
		self::assertSame( $placeholder, apply_filters( 'woocommerce_order_item_thumbnail', $placeholder, $lines[ Options::ROLE_PART ][0] ), 'a part keeps WooCommerce\'s' );
		$kit = wc_get_product( $this->kit );
		$kit->set_image_id( \CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles::attachment( 300, 300 ) );
		$kit->save();
		self::assertSame( '<img src="kit.png">', apply_filters( 'woocommerce_order_item_thumbnail', '<img src="kit.png">', $lines[ Options::ROLE_KIT ][0] ), 'a kit with a photo of its own keeps it' );
		// phpcs:enable
		update_option( 'woocommerce_feature_email_improvements_enabled', 'yes' );
		$kit->set_image_id( 0 );
		$kit->save();
		$with  = substr_count( self::email( $order, false ), 'alt="Placeholder"' );
		$hooks = $this->service( \CreativeBranding\SkateboardBuilder\Order\CustomerOrderHooks::class );
		remove_filter( 'woocommerce_order_item_thumbnail', array( $hooks, 'thumbnail' ) );
		$without = substr_count( self::email( $order, false ), 'alt="Placeholder"' );
		add_filter( 'woocommerce_order_item_thumbnail', array( $hooks, 'thumbnail' ), 10, 2 );
		self::assertSame( $without - 1, $with, 'in the email itself, the kit\'s line alone' );
	}

	public function test_a_picture_not_made_yet_is_asked_for_and_the_email_goes_without(): void {
		$order = $this->order( false );
		$html  = self::email( $order, false );
		self::assertStringNotContainsString( 'cbuild-email-picture', $html );
		self::assertNotSame( array(), self::waiting( ComposedPictures::JOB ) );
		self::assertStringNotContainsString( 'Assembled builds ship in 3 days.', $html, 'not assembled: no lead time' );
	}

	// C-104 (D-1353): a checkout sends the shop's email and the customer's in one request, and the picture is asked for
	// once, as every page asks (D-252).
	public function test_two_emails_in_one_request_ask_once_for_the_picture(): void {
		$order = $this->order( false );
		// A deck with a layer image, so there is a board to draw (as above).
		$deck = wc_get_product( $this->parts['deck'] );
		$deck->update_meta_data( Options::META_LAYER, (string) \CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles::attachment( 420, 1626 ) );
		$deck->save();
		as_unschedule_all_actions( Options::JOB_COMPOSE_PICTURE );
		self::email( $order, false );
		self::assertNotSame( array(), self::waiting( ComposedPictures::JOB ), 'the first email asks' );
		as_unschedule_all_actions( Options::JOB_COMPOSE_PICTURE );
		$html = self::email( $order, false );
		self::assertStringNotContainsString( 'cbuild-email-picture', $html, 'the email still goes without' );
		self::assertSame( array(), self::waiting( ComposedPictures::JOB ), 'and is not asked for again' );
	}

	public function test_the_order_page_lists_parts_under_their_kit_with_the_builds_picture(): void {
		$order = $this->order( true );
		$deck  = wc_get_product( $this->parts['deck'] );
		$deck->update_meta_data( Options::META_LAYER, (string) \CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles::attachment( 420, 1626 ) );
		$deck->save();
		$this->service( ComposedPictures::class )->compose( $this->kit, $this->picks() );
		ob_start();
		woocommerce_order_details_table( $order->get_id() );
		$html = (string) ob_get_clean();
		self::assertStringContainsString( 'cbuild-order-part', $html );
		self::assertMatchesRegularExpression( '/<img src="[^"]+" alt="The build, as drawn"/', $html, 'F4: the parts follow, so the alt does not repeat them' );
	}

	/**
	 * Milestone 13's walkthrough: Kadence and Storefront dequeue `woocommerce-general`, where the rule that indents a
	 * part's row under its kit, on an order's page in My account, was put. It prints on the plugin's own handle (D-450).
	 */
	public function test_the_order_pages_indent_prints_when_the_theme_dequeues_woocommerce_general(): void {
		$dequeue = static function (): void {
			wp_dequeue_style( 'woocommerce-general' );
		};
		add_action( 'wp_enqueue_scripts', $dequeue, 100 );
		$kept = $GLOBALS['wp_styles'] ?? null;
		try {
			$GLOBALS['wp_styles'] = new \WP_Styles(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- A fresh set of styles for the test, restored below.
			$account = self::factory()->post->create(
				array(
					'post_type'    => 'page',
					'post_content' => '<!-- wp:shortcode -->[woocommerce_my_account]<!-- /wp:shortcode -->',
				)
			);
			update_option( 'woocommerce_myaccount_page_id', $account );
			$this->go_to( (string) get_permalink( $account ) );
			self::assertTrue( is_account_page(), 'in My account' );
			do_action( 'wp_enqueue_scripts' );
			self::assertFalse( wp_style_is( 'woocommerce-general', 'enqueued' ), 'the theme has dequeued WooCommerce\'s styles' );
			ob_start();
			wp_print_styles();
			self::assertStringContainsString( '.cbuild-order-part td:first-child', (string) ob_get_clean(), 'a part\'s row indented under its kit' );

			$GLOBALS['wp_styles'] = new \WP_Styles(); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- As above.
			$this->go_to( home_url( '/' ) );
			do_action( 'wp_enqueue_scripts' );
			ob_start();
			wp_print_styles();
			self::assertStringNotContainsString( 'cbuild-order-part', (string) ob_get_clean(), 'not on a page with no order' );
		} finally {
			remove_action( 'wp_enqueue_scripts', $dequeue, 100 );
			$GLOBALS['wp_styles'] = $kept; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- Restored.
		}
	}

	/**
	 * The kit's assembly words, as the shop owner wrote them.
	 *
	 * @param string $lead The lead time.
	 */
	private function leadTime( string $lead ): void {
		$kit = wc_get_product( $this->kit );
		KitDocuments::write(
			$kit,
			Options::META_KIT_ASSEMBLY,
			array(
				'schema_version' => 1,
				'default_on'     => false,
				'fee'            => '15',
				'lead_time'      => $lead,
				'returns_notice' => 'An assembled board comes back as a whole.',
			)
		);
		$kit->save();
	}

	public function test_a_plain_text_email_keeps_an_apostrophe(): void {
		$this->leadTime( "Livraison d'ici 3 jours." );
		$order = $this->order( true );
		$text  = self::email( $order, true );
		self::assertStringContainsString( "Livraison d'ici 3 jours.", $text );
	}

	/**
	 * Roadmap, milestone 8: "Emails in English and French." WooCommerce writes a customer's email in the site's
	 * language (includes/emails/class-wc-email.php:443, `wc_switch_to_site_locale()`), or the one a translation plugin
	 * chooses there; the plugin's words and the slots' labels follow it, the part names are as sold.
	 */
	public function test_an_email_written_in_french_names_the_build_in_french_in_every_form(): void {
		$order  = $this->order( true );
		$deck   = wc_get_product( $this->parts['deck'] );
		$deck->update_meta_data( Options::META_LAYER, (string) \CreativeBranding\SkateboardBuilder\Tests\Support\LayerFiles::attachment( 420, 1626 ) );
		$deck->save();
		$this->service( ComposedPictures::class )->compose( $this->kit, $this->picks() );
		$french = array(
			'The build: %s.'      => 'La planche : %s.',
			'The build, as drawn' => 'Le montage, tel que dessiné',
			'%1$s: %2$s'          => '%1$s : %2$s',
		);
		add_filter(
			'gettext_creative-skateboard-builder',
			static fn( string $translation, string $text ): string => 'fr_CA' === determine_locale() ? ( $french[ $text ] ?? $translation ) : $translation,
			10,
			2
		);
		// A translation plugin's answer for the shop's own label, as it would give it in French.
		add_filter( 'cbuild_slot_label', static fn( string $label, string $slot ): string => 'fr_CA' === determine_locale() && 'deck' === $slot ? 'Plateau' : $label, 10, 2 );
		[ $text, $html ] = InFrench::during(
			static function () use ( $order ): array {
				$html = array();
				foreach ( array( 'no', 'yes' ) as $improved ) {
					update_option( 'woocommerce_feature_email_improvements_enabled', $improved );
					$html[ $improved ] = self::email( $order, false );
				}
				return array( self::email( $order, true ), $html );
			}
		);
		self::assertStringContainsString( 'La planche : Plateau : Deck; ', $text );
		// The 1.6.0 audit's S4-1: the deck's own line is named by the same label as the build's description.
		self::assertStringNotContainsString( 'Deck : Deck', $text, 'the line, as the description' );
		foreach ( $html as $improved => $page ) {
			self::assertStringContainsString( 'alt="Le montage, tel que dessiné"', $page, 'layout ' . $improved );
			self::assertStringNotContainsString( 'Deck : Deck', $page, 'the line, layout ' . $improved );
		}
	}
}
