<?php
/**
 * A build on the customer's order: its picture and words on the order and in the emails, its parts under its kit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Front\BuilderView\GraphicShown;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Service\ComposedPictures;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Words\ProofWords;
use WC_Email;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Orders, for the customer, in their emails, in My account and after checkout (roadmap, milestone 8; named for them
 * in 1.7.0, the cohesion review's C-98). Each build is read through `OrderLines`, as the Build box and the
 * ticket read it, from the kit item's snapshot (D-133): the parts as sold, never the kit as it is now. Each callback
 * asks the class whose job it is, `EmailPicture`, `EmailNotes`, `PartRowIndent` or `KitThumbnail`, and only the email
 * being written is kept here (the second pass's ADMIN-1, D-1583).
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
 * @since 1.7.0 From 0.8.0 to 1.6.0, `Order\EmailHooks`.
 */
final class CustomerOrderHooks implements Hookable {

	/**
	 * The email being written, its ID such as `customer_processing_order`, between its order table's start and end;
	 * null outside an email, on an order's own page (D-600).
	 *
	 * @var string|null
	 */
	private ?string $email = null;

	/**
	 * The orders' graphics, from 1.10.0's container alone (D-208); null in a copy an earlier release built.
	 *
	 * @var (Closure(): GraphicReviews)|null
	 */
	private ?Closure $reviews = null;

	/**
	 * What carries a graphic inside an email, from 1.10.0's container alone; null in a copy an earlier release built.
	 *
	 * @var (Closure(): GraphicMail)|null
	 */
	private ?Closure $mail = null;

	/**
	 * What the shopper is told of their own graphic on an order, from 1.10.0's container alone; null in a copy an
	 * earlier release built.
	 *
	 * @var (Closure(): GraphicLineSaid)|null
	 */
	private ?Closure $said = null;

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
	 * A copy that shows a build with the shopper's own graphic by the graphic, never the stock deck: on the order's own
	 * page from its address, and in an email inside it (#288, D-2815, D-2816); and whose deck's line says the graphic,
	 * its returns notice and the days it adds, which an email's notes say too (D-2817).
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicReviews  $reviews The orders' graphics.
	 * @param Closure(): GraphicMail     $mail    What carries a graphic inside an email.
	 * @param Closure(): GraphicLineSaid $said    What the shopper is told of the graphic on the order.
	 */
	public function withGraphics( Closure $reviews, Closure $mail, Closure $said ): self {
		$copy          = clone $this;
		$copy->reviews = $reviews;
		$copy->mail    = $mail;
		$copy->said    = $said;
		return $copy;
	}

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
		// wp-includes/pluggable.php, wp_mail(): the mail's body is set before PHPMailer is handed over (D-2816).
		add_action( 'phpmailer_init', array( $this, 'mailed' ), 10, 1 );
		// includes/class-wc-order-item.php:377, after OrderHooks' at 10: the deck's line says its graphic (D-2817).
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'meta' ), 20, 2 );
	}

	/**
	 * A deck's line that carries the shopper's own graphic says so wherever the shopper reads the order's lines: the
	 * graphic, where its review stands, the returns notice and the days it adds (the 1.10.0 walkthrough's D-2, D-2817).
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $listed The line's meta, as WooCommerce formatted it.
	 * @param mixed $item   The order's line.
	 * @return mixed
	 */
	public function meta( mixed $listed, mixed $item = null ): mixed {
		return null === $this->said ? $listed : ( $this->said )()->meta( $listed, $item );
	}

	/**
	 * A mail is about to go: the graphics an order's email drew go inside it, and with no other (D-2816).
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $mailer WordPress's PHPMailer.
	 */
	public function mailed( mixed $mailer ): void {
		if ( null !== $this->mail ) {
			( $this->mail )()->attach( $mailer );
		}
	}

	/**
	 * On an order's own page, in My account and after checkout: a part's row indented under its kit. On the plugin's
	 * own handle, not WooCommerce's: Kadence and Storefront dequeue `woocommerce-general` (D-450).
	 *
	 * @since 0.8.0
	 */
	public function pageStyles(): void {
		PartRowIndent::onPage();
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
		( new EmailPicture( $this->pictures, $this->view, $this->reviews, $this->mail ) )->under( $item, $order, $plain, $this->email );
	}

	/**
	 * After the order table: each assembled build's lead time and returns notice, as the shopper read them, each
	 * said once. The shop's own emails keep the lead time, the promise its workshop keeps, and leave out the returns
	 * notice, which is said to the shopper (the options audit's E2, D-596). A build whose deck is printed with the
	 * shopper's own graphic says the days that adds after its assembly time (D-2817).
	 *
	 * @since 0.8.0
	 * @since 1.10.0 The days a build's own graphic adds.
	 *
	 * @param mixed $order The order.
	 * @param mixed $admin Whether the email goes to the shop.
	 * @param mixed $plain Whether the email is plain text.
	 */
	public function notes( mixed $order, mixed $admin = false, mixed $plain = false ): void {
		EmailNotes::after( $order, $admin, $plain, null === $this->said ? array() : ( $this->said )()->leads( $order ) );
	}

	/**
	 * An email's thumbnail of the kit's line: none where the kit has no photo of its own, since the build's picture
	 * follows it, where WooCommerce would draw its placeholder, alt "Placeholder" (Cowork's review of 0.9.0, F4). A
	 * deck's line that carries the shopper's own graphic shows the graphic, carried inside the email, or nothing where
	 * it can't be, never the stock deck (D-2815).
	 *
	 * @since 1.0.0
	 * @since 1.10.0 A deck's line with the shopper's own graphic.
	 *
	 * @param mixed $image The thumbnail's HTML.
	 * @param mixed $item  The order's line.
	 * @return mixed
	 */
	public function thumbnail( mixed $image, mixed $item = null ): mixed {
		$line = $item instanceof WC_Order_Item_Product ? GraphicLine::read( $item->get_meta( GraphicLineKeys::LINE, true ) ) : null;
		if ( null === $line ) {
			return KitThumbnail::of( $image, $item );
		}
		$cid = null === $this->mail ? null : ( $this->mail )()->cid( $line->token );
		return null === $cid ? '' : GraphicShown::img( $cid, ProofWords::own(), 'cbuild-email-graphic', 48, 48 );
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
		return PartRowIndent::marked( $classes, $item );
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
		return PartRowIndent::inEmail( $css );
	}
}
