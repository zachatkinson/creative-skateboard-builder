<?php
/**
 * The shop's email once an order with a graphic is placed.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order\Email;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\GraphicEmailIds;
use CreativeBranding\SkateboardBuilder\Words\GraphicEmailWords;
use CreativeBranding\SkateboardBuilder\Words\WaitingEmailWords;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Graphic waiting for approval" (D-2510): to the shop's recipients, once, when an order whose lines carry a shopper's
 * own graphic is placed, with how many and a link to the order's screen. Placed is as WooCommerce's New order email
 * has it: the order goes from waiting for payment, failed or cancelled to processing, completed or on hold
 * (`includes/emails/class-wc-email-new-order.php:43-51`, WooCommerce 11.3.1). The order keeps
 * `_cbuild_graphic_waiting_sent` once it is sent, so a second payment does not send it again.
 *
 * @since 1.10.0
 */
final class GraphicWaitingEmail extends GraphicEmail {

	/**
	 * The order meta that says it was sent.
	 *
	 * @since 1.10.0
	 */
	public const string SENT = '_cbuild_graphic_waiting_sent';

	/**
	 * How many graphics the order being sent waits on, for the subject and heading (#389, D-3846). 1 outside a send,
	 * as on the settings screen.
	 *
	 * @var int
	 */
	private int $graphics = 1;

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(int): int $count How many of an order's lines carry a graphic.
	 */
	public function __construct( private Closure $count ) {
		parent::__construct( GraphicEmailIds::WAITING, false );
		$recipient       = $this->get_option( 'recipient', self::admin() );
		$this->recipient = is_string( $recipient ) && '' !== $recipient ? $recipient : self::admin();
		foreach ( array( 'pending', 'failed', 'cancelled' ) as $from ) {
			foreach ( array( 'processing', 'completed', 'on-hold' ) as $to ) {
				add_action( 'woocommerce_order_status_' . $from . '_to_' . $to . '_notification', array( $this, 'trigger' ), 10, 2 );
			}
		}
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function init_form_fields(): void {
		parent::init_form_fields();
		$this->form_fields = array_slice( $this->form_fields, 0, 1, true ) + array(
			'recipient' => array(
				'title'       => GraphicEmailWords::recipients(),
				'type'        => 'text',
				'description' => GraphicEmailWords::recipientsHelp( self::admin() ),
				'placeholder' => '',
				'default'     => '',
				'desc_tip'    => true,
			),
		) + $this->form_fields;
	}

	/**
	 * The default subject, by how many graphics the order waits on (#389, D-3846).
	 *
	 * @since 1.13.0
	 */
	public function get_default_subject() {
		return WaitingEmailWords::subject( $this->graphics );
	}

	/**
	 * The default heading, by how many graphics the order waits on (#389, D-3846).
	 *
	 * @since 1.13.0
	 */
	public function get_default_heading() {
		return WaitingEmailWords::heading( $this->graphics );
	}

	/**
	 * The site's admin email address, where the shop's recipients are left empty.
	 */
	private static function admin(): string {
		$admin = get_option( 'admin_email' );
		return is_string( $admin ) ? $admin : '';
	}

	/**
	 * Send it for an order just placed, if its lines carry a graphic and it has not gone for the order before.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $order The order's ID.
	 * @param mixed $found The order, as WooCommerce passes it.
	 */
	public function trigger( mixed $order, mixed $found = null ): void {
		if ( ! $found instanceof WC_Order ) {
			$found = is_numeric( $order ) ? wc_get_order( (int) $order ) : null;
		}
		if ( ! $found instanceof WC_Order || '' !== $found->get_meta( self::SENT ) ) {
			return;
		}
		$count = ( $this->count )( $found->get_id() );
		if ( 0 === $count ) {
			return;
		}
		$this->graphics = $count;
		$number         = $found->get_order_number();
		if ( $this->deliver( $found, static fn(): array => array( GraphicEmailWords::waiting( $number, $count ) ), $found->get_edit_order_url() ) ) {
			$found->update_meta_data( self::SENT, '1' );
			$found->save();
		}
	}
}
