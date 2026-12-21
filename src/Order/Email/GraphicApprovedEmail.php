<?php
/**
 * The shopper's email once staff approve their graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order\Email;

use CreativeBranding\SkateboardBuilder\Service\GraphicEmailIds;
use CreativeBranding\SkateboardBuilder\Words\GraphicEmailLines;
use CreativeBranding\SkateboardBuilder\Words\UnpaidWords;
use WC_Order;
use WC_Order_Item;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Graphic approved" (D-2510): the deck's graphic goes to print. From 1.11.0 the days printing adds are said once, on
 * the deck's line in the order's details (#351, D-3253). Sent on `cbuild_graphic_approved`, which WooCommerce's mailer hears as one of its
 * email actions.
 *
 * @since 1.10.0
 */
final class GraphicApprovedEmail extends GraphicEmail {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 * @since 1.11.0 No days: the deck's line says them (#351, D-3253).
	 */
	public function __construct() {
		parent::__construct( GraphicEmailIds::APPROVED, true );
		add_action( 'cbuild_graphic_approved_notification', array( $this, 'trigger' ), 10, 2 );
	}

	/**
	 * Send it for a line just approved.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $order The order's ID.
	 * @param mixed $item  The deck's line's ID.
	 */
	public function trigger( mixed $order, mixed $item = 0 ): void {
		$found = is_numeric( $order ) ? wc_get_order( (int) $order ) : null;
		$line  = $found instanceof WC_Order && is_numeric( $item ) ? $found->get_item( (int) $item ) : null;
		if ( ! $found instanceof WC_Order || ! $line instanceof WC_Order_Item ) {
			return;
		}
		// The deck named once, in the order's details, and the days said once, on its line (#351, D-3253).
		// On an order not paid yet, printing waits for the payment (#349, D-3255).
		$paid = $found->is_paid();
		$this->deliver( $found, static fn(): array => array( $paid ? GraphicEmailLines::approved() : UnpaidWords::approved() ) );
	}
}
