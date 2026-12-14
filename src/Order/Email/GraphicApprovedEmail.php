<?php
/**
 * The shopper's email once staff approve their graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order\Email;

use Closure;
use CreativeBranding\SkateboardBuilder\Words\GraphicEmailWords;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use WC_Order;
use WC_Order_Item;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Graphic approved" (D-2510): the deck's graphic goes to print, and the days printing adds to the order's lead time,
 * the shop's `graphic_lead_days`. Sent on `cbuild_graphic_approved`, which WooCommerce's mailer hears as one of its
 * email actions.
 *
 * @since 1.10.0
 */
final class GraphicApprovedEmail extends GraphicEmail {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): int $lead The days printing adds, read when it is sent.
	 */
	public function __construct( private Closure $lead ) {
		parent::__construct( 'cbuild_graphic_approved', true );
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
		$deck = $line->get_name();
		$days = ( $this->lead )();
		$this->deliver( $found, static fn(): array => array_values( array_filter( array( ReviewWords::approved( $deck ), GraphicEmailWords::lead( $days ) ), static fn( string $line ): bool => '' !== $line ) ) );
	}
}
