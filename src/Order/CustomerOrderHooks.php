<?php
/**
 * A build on the customer's order: its picture and words on the order and in the emails, its parts under its kit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Service\OrderedBuild;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Email;
use WC_Order;
use WC_Order_Item_Product;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Orders, for the customer, in their emails, in My account and after checkout (roadmap, milestone 8; named for them
 * in 1.7.0, the cohesion review's C-98). Each build is read through `OrderLines`, as the Build box and the
 * ticket read it, from the kit item's snapshot (D-133): the parts as sold, never the kit as it is now.
 *
 * - **The picture,** under the kit's line on the order's page and in an HTML email, with the build in words as its alt
 *   text; in a plain-text email, the words alone. `woocommerce_order_item_meta_end`
 *   (templates/emails/email-order-items.php:148 and :210, the two layouts; templates/emails/plain/email-order-items.php:112;
 *   templates/order/order-details-item.php). The picture is the one made for emails; where it is not made yet, it is
 *   asked for as a page asks (D-205) and the line goes without.
 * - **Lead time and returns notice,** after the order table, once each for the order, as the shopper read them at the
 *   review. `woocommerce_email_after_order_table` (templates/emails/email-order-details.php).
 * - **Parts under their kit:** a class on each part's row, `woocommerce_order_item_class`
 *   (templates/order/order-details-item.php:26, templates/emails/email-order-items.php:59), and the emails' styles
 *   indent it.
 * - **Language.** The words are those of the email as WooCommerce writes it: the site's language for a customer's
 *   email (includes/emails/class-wc-email.php:443), or the one a translation plugin chooses there. Slot labels follow
 *   it; the part names are as sold, as WooCommerce's own lines' are (D-222).
 *
 * @since 0.8.0
 */
final class CustomerOrderHooks implements Hookable {

	/**
	 * The order page's style handle, the plugin's own, so a theme that dequeues WooCommerce's styles keeps it (D-450).
	 */
	private const string STYLE = 'cbuild-order-page';

	/**
	 * The email being written, its ID such as `customer_processing_order`, between its order table's start and end;
	 * null outside an email, on an order's own page (D-600).
	 *
	 * @var string|null
	 */
	private ?string $email = null;

	/**
	 * Constructor.
	 *
	 * @since 0.8.0
	 *
	 * @param Closure(): ComposedPictures $pictures The builds' pictures, built when an order has a build in it.
	 * @param Closure(): WorkshopView     $view     How a build is named, as the Build box names it.
	 */
	public function __construct( private Closure $pictures, private Closure $view ) {}


	/**
	 * Attach hooks.
	 *
	 * @since 0.8.0
	 */
	public function register(): void {
		// The email the items are written for: the order items' own hook does not say (templates/emails/
		// email-order-details.php:49 and :225, WooCommerce 11.3.1).
		add_action( 'woocommerce_email_before_order_table', array( $this, 'writing' ), 10, 4 );
		add_action( 'woocommerce_order_item_meta_end', array( $this, 'picture' ), 10, 4 );
		add_action( 'woocommerce_email_after_order_table', array( $this, 'notes' ), 10, 3 );
		add_action( 'woocommerce_email_after_order_table', array( $this, 'written' ), PHP_INT_MAX, 0 );
		add_filter( 'woocommerce_order_item_class', array( $this, 'rowClass' ), 10, 2 );
		// WooCommerce 11.3.0, templates/emails/email-order-items.php:80 and :166.
		add_filter( 'woocommerce_order_item_thumbnail', array( $this, 'thumbnail' ), 10, 2 );
		add_filter( 'woocommerce_email_styles', array( $this, 'styles' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'pageStyles' ), 20 );
	}

	/**
	 * On an order's own page, in My account and after checkout: a part's row indented under its kit. On the plugin's
	 * own handle, not WooCommerce's: Kadence and Storefront dequeue `woocommerce-general` (D-450).
	 *
	 * @since 0.8.0
	 */
	public function pageStyles(): void {
		if ( function_exists( 'is_account_page' ) && ( is_account_page() || is_order_received_page() ) ) {
			// A handle with no file: WordPress prints what is added to it and asks for nothing (as the carts' styles).
			wp_register_style( self::STYLE, false, array(), CBUILD_VERSION );
			wp_add_inline_style( self::STYLE, self::indent( 'inline-start' ) );
			wp_enqueue_style( self::STYLE );
		}
	}

	/**
	 * An email's order table starts: which email it is.
	 *
	 * @since 1.5.0
	 *
	 * @param mixed $order The order.
	 * @param mixed $admin Whether the email goes to the shop.
	 * @param mixed $plain Whether the email is plain text.
	 * @param mixed $email The email.
	 */
	public function writing( mixed $order = null, mixed $admin = false, mixed $plain = false, mixed $email = null ): void {
		unset( $order, $admin, $plain );
		$this->email = $email instanceof WC_Email ? $email->id : '';
	}

	/**
	 * An email's order table ends.
	 *
	 * @since 1.5.0
	 */
	public function written(): void {
		$this->email = null;
	}

	/**
	 * Under a kit's line, in an email or on the order's own page (spec: Orders): the build's picture, with a short alt
	 * since its parts are listed below it, or the build in words in a plain-text email.
	 *
	 * @since 0.8.0
	 *
	 * @param mixed $id    The item's ID.
	 * @param mixed $item  The order item.
	 * @param mixed $order The order.
	 * @param mixed $plain Whether the email is plain text.
	 */
	public function picture( mixed $id, mixed $item, mixed $order = null, mixed $plain = false ): void {
		unset( $id );
		$build = self::build( $item, $order );
		if ( null === $build ) {
			return;
		}
		if ( true === $plain ) {
			$words = WorkshopWords::described( ( $this->view )()->named( $build ) );
			// Plain text is not escaped for HTML: WooCommerce's clean-up drops an entity it does not know, such as
			// &#039;, and French would lose its apostrophes (class-wc-email.php:216, :244).
			echo "\n" . wp_kses( $words, array() ) . "\n";
			return;
		}
		// The order the build was read from: the one given, or the line's own (as build() reads it).
		$sold = $order instanceof WC_Order ? $order : ( $item instanceof WC_Order_Item_Product ? $item->get_order() : null );
		if ( null !== $this->email && $sold instanceof WC_Order ) {
			/**
			 * Filter whether an HTML order email shows the build's picture under its kit's line. The parts are listed
			 * either way, and a plain-text email says the build in words.
			 *
			 * @since 1.5.0
			 *
			 * @param bool     $show  Whether to show it. Default true.
			 * @param WC_Order $order The order.
			 * @param string   $email The email's ID, such as `customer_processing_order` or `new_order`; empty where
			 *                        WooCommerce did not say.
			 */
			if ( true !== apply_filters( 'cbuild_email_picture', true, $sold, $this->email ) ) {
				return;
			}
		}
		$parts = array();
		foreach ( $build->picks as $slot => $pick ) {
			$parts[ $slot ] = $pick->part;
		}
		// Until it is made, asked for once a request where the host can draw, as every page asks: a checkout sends the
		// shop's email and the customer's together (C-104).
		$url = ( $this->pictures )()->wanted( $build->kit, $parts, ComposedPictures::EMAIL );
		if ( null === $url ) {
			return;
		}
		// Made at 600 pixels square, shown at half that, so it is sharp on a dense screen and fits a phone's mail app.
		// The parts are listed under the kit's line, so the alt says what the picture is and does not read them all
		// again; not empty, so a mail app that blocks images still shows something (Cowork's 0.8.0 review, F4).
		printf(
			'<div class="cbuild-email-picture" style="margin-top:8px"><img src="%1$s" alt="%2$s" width="300" height="300" style="display:block;max-width:100%%;height:auto;border:0" /></div>',
			esc_url( $url ),
			esc_attr__( 'The build, as drawn', 'creative-skateboard-builder' )
		);
	}

	/**
	 * After the order table: each assembled build's lead time and returns notice, as the shopper read them, each
	 * said once. The shop's own emails keep the lead time, the promise its workshop keeps, and leave out the returns
	 * notice, which is said to the shopper (the options audit's E2, D-596).
	 *
	 * @since 0.8.0
	 *
	 * @param mixed $order The order.
	 * @param mixed $admin Whether the email goes to the shop.
	 * @param mixed $plain Whether the email is plain text.
	 */
	public function notes( mixed $order, mixed $admin = false, mixed $plain = false ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		$said = array();
		foreach ( OrderLines::read( $order )->builds as $build ) {
			foreach ( $build->notes as $key => $note ) {
				if ( true !== $admin || 'returns_notice' !== $key ) {
					$said[ $note ] = $note;
				}
			}
		}
		if ( array() === $said ) {
			return;
		}
		if ( true === $plain ) {
			echo "\n" . wp_kses( implode( "\n\n", $said ), array() ) . "\n\n";
			return;
		}
		echo '<div class="cbuild-email-notes" style="margin-bottom:40px">';
		foreach ( $said as $text ) {
			echo '<p>' . esc_html( $text ) . '</p>';
		}
		echo '</div>';
	}

	/**
	 * An email's thumbnail of the kit's line: none where the kit has no photo of its own, since the build's picture
	 * follows it, where WooCommerce would draw its placeholder, alt "Placeholder" (Cowork's review of 0.9.0, F4).
	 *
	 * @since 1.0.0
	 *
	 * @param mixed $image The thumbnail's HTML.
	 * @param mixed $item  The order's line.
	 * @return mixed
	 */
	public function thumbnail( mixed $image, mixed $item = null ): mixed {
		if ( ! $item instanceof WC_Order_Item_Product || Options::ROLE_KIT !== $item->get_meta( Options::ORDER_ROLE ) ) {
			return $image;
		}
		$kit = $item->get_product();
		return $kit instanceof WC_Product && $kit->get_image_id() > 0 ? $image : '';
	}

	/**
	 * A part's row, marked as under its kit.
	 *
	 * @since 0.8.0
	 *
	 * @param mixed $classes The row's classes.
	 * @param mixed $item    The order item.
	 * @return mixed
	 */
	public function rowClass( mixed $classes, mixed $item = null ): mixed {
		if ( is_string( $classes ) && $item instanceof WC_Order_Item_Product && Options::ROLE_PART === $item->get_meta( Options::ORDER_ROLE ) ) {
			return trim( $classes . ' cbuild-order-part' );
		}
		return $classes;
	}

	/**
	 * The emails' styles, with a part's row indented under its kit.
	 *
	 * @since 0.8.0
	 *
	 * @param mixed $css WooCommerce's styles.
	 * @return mixed
	 */
	public function styles( mixed $css ): mixed {
		// Physical padding: Outlook reads no logical property.
		return is_string( $css ) ? $css . "\n" . self::indent( is_rtl() ? 'right' : 'left' ) . "\n" : $css;
	}

	/**
	 * A part's row, indented under its kit: the one rule, for the page and the emails.
	 *
	 * @param string $side The side the indent is on: `inline-start` on a page, `left` or `right` in an email.
	 */
	private static function indent( string $side ): string {
		return '.cbuild-order-part td:first-child, .cbuild-order-part th:first-child { padding-' . $side . ': 24px; }';
	}

	/**
	 * The build whose kit is this line, read from its snapshot; null for any other line, or a build whose snapshot does
	 * not read, since its picture cannot be drawn and the Build box already says what is wrong.
	 *
	 * @param mixed $item  The order item.
	 * @param mixed $order The order.
	 */
	private static function build( mixed $item, mixed $order ): ?OrderedBuild {
		if ( ! $item instanceof WC_Order_Item_Product || Options::ROLE_KIT !== $item->get_meta( Options::ORDER_ROLE ) ) {
			return null;
		}
		$order = $order instanceof WC_Order ? $order : $item->get_order();
		if ( ! $order instanceof WC_Order ) {
			return null;
		}
		foreach ( OrderLines::read( $order )->builds as $build ) {
			if ( $build->item === $item->get_id() ) {
				return $build->read && $build->kit > 0 ? $build : null;
			}
		}
		return null;
	}
}
