<?php
/**
 * One of the graphic's emails, WooCommerce's own kind.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order\Email;

use CreativeBranding\SkateboardBuilder\Words\GraphicEmailWords;
use WC_Email;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the three share (D-2510): a `WC_Email`, so WooCommerce > Settings > Emails turns each on or off and words its
 * subject, heading and closing, and WooCommerce's mailer sends it in the shop's header and footer, with the order's
 * details, from the plugin's template, which a theme may override under `creative-skateboard-builder/emails/`. Each
 * says its own lines; the order's note says the same to staff.
 *
 * Built only by `Order\GraphicEmailHooks` on `woocommerce_email_classes`, once WooCommerce has loaded `WC_Email`.
 *
 * @since 1.10.0
 */
abstract class GraphicEmail extends WC_Email {

	/**
	 * The lines this sending says, as plain text.
	 *
	 * @var list<string>
	 */
	protected array $lines = array();

	/**
	 * A link under the lines, or null.
	 *
	 * @var array{url: string, text: string}|null
	 */
	protected ?array $link = null;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param string $id       The email's ID.
	 * @param bool   $customer Whether it goes to the shopper, or to the shop.
	 */
	public function __construct( string $id, bool $customer ) {
		$this->id             = $id;
		$this->customer_email = $customer;
		$this->title          = GraphicEmailWords::title( $id );
		$this->email_group    = $customer ? 'order-updates' : 'orders';
		$this->template_base  = CBUILD_PATH . 'templates/';
		$this->template_html  = 'emails/graphic.php';
		$this->template_plain = 'emails/plain/graphic.php';
		$this->placeholders   = array(
			'{order_date}'   => '',
			'{order_number}' => '',
		);
		parent::__construct();
		$this->description = GraphicEmailWords::description( $id );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function get_default_subject() {
		return GraphicEmailWords::subject( $this->id );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function get_default_heading() {
		return GraphicEmailWords::heading( $this->id );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function get_content_html() {
		return $this->content( $this->template_html, false );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function get_content_plain() {
		return $this->content( $this->template_plain, true );
	}

	/**
	 * Send it about an order, in the recipient's language, where it is on and has someone to go to: whether it went.
	 *
	 * @param WC_Order                         $order The order.
	 * @param callable(WC_Order): list<string> $lines What it says, read once the language is set.
	 * @param string                           $link  A link to give under the lines, or none.
	 */
	protected function deliver( WC_Order $order, callable $lines, string $link = '' ): bool {
		$this->setup_locale();
		$this->object = $order;
		if ( $this->customer_email ) {
			$this->recipient = $order->get_billing_email();
		}
		$created                              = $order->get_date_created();
		$this->placeholders['{order_date}']   = null === $created ? '' : wc_format_datetime( $created );
		$this->placeholders['{order_number}'] = $order->get_order_number();
		$this->lines                          = $lines( $order );
		$this->link                           = '' === $link ? null : array(
			'url'  => $link,
			'text' => GraphicEmailWords::open(),
		);
		$sent                                 = $this->is_enabled() && '' !== $this->get_recipient()
			&& $this->send( $this->get_recipient(), $this->get_subject(), $this->get_content(), $this->get_headers(), $this->get_attachments() );
		$this->restore_locale();
		return $sent;
	}

	/**
	 * The email's body from its template.
	 *
	 * @param string $template The template, under the plugin's `templates/`.
	 * @param bool   $plain    Whether as plain text.
	 */
	private function content( string $template, bool $plain ): string {
		return wc_get_template_html(
			$template,
			array(
				'order'              => $this->object,
				'email_heading'      => $this->get_heading(),
				'additional_content' => $this->get_additional_content(),
				'lines'              => $this->lines,
				'link'               => $this->link,
				'sent_to_admin'      => ! $this->customer_email,
				'plain_text'         => $plain,
				'email'              => $this,
			),
			'creative-skateboard-builder/',
			$this->template_base
		);
	}
}
