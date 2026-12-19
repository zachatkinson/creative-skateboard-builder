<?php
/**
 * The shopper's email once staff refuse their graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order\Email;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Domain\Kit\OrderSnapshot;
use CreativeBranding\SkateboardBuilder\Order\ItemRole;
use CreativeBranding\SkateboardBuilder\Order\RefusedDeckBuild;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ReviewMeta;
use CreativeBranding\SkateboardBuilder\Words\GraphicEmailLines;
use CreativeBranding\SkateboardBuilder\Words\ReviewWords;
use WC_Order;
use WC_Order_Item;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * "Graphic refused" (D-2510): the shop can't print the deck's graphic, the deck is refunded, and why. Sent on
 * `cbuild_graphic_refused`, once the refund is made, which WooCommerce's mailer hears as one of its email actions;
 * WooCommerce's own refund email goes too.
 *
 * @since 1.10.0
 */
final class GraphicRefusedEmail extends GraphicEmail {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 */
	public function __construct() {
		parent::__construct( 'cbuild_graphic_refused', true );
		add_action( 'cbuild_graphic_refused_notification', array( $this, 'trigger' ), 10, 3 );
	}

	/**
	 * Send it for a line just refused.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $order  The order's ID.
	 * @param mixed $item   The deck's line's ID.
	 * @param mixed $reason Why, as kept: the shop's own words, or the plugin's own in English (D-2694).
	 */
	public function trigger( mixed $order, mixed $item = 0, mixed $reason = '' ): void {
		$found = is_numeric( $order ) ? wc_get_order( (int) $order ) : null;
		$line  = $found instanceof WC_Order && is_numeric( $item ) ? $found->get_item( (int) $item ) : null;
		if ( ! $found instanceof WC_Order || ! $line instanceof WC_Order_Item || ! is_string( $reason ) ) {
			return;
		}
		$review   = Review::read( ReviewMeta::of( $line ) );
		$refunded = $review->refunded ?? true;
		$byHand   = $review->byHand ?? false;
		// The reason put in the email's language once WooCommerce has switched to it (A4's audit, F4, D-2694), and the
		// refund said only where the order was paid (F3, D-2692).
		// The deck named once, in the order's details below (#351, D-3253), then what comes next: the rest of the order,
		// where there is more than the deck, and how to get a deck (#346, D-3254); from 1.12.0, where the deck's build is
		// assembled, that the board waits for its deck, and the rest outside the build (#365, D-3713).
		$lines = array();
		foreach ( $found->get_items() as $each ) {
			$lines[] = array(
				'id'        => $each->get_id(),
				'build'     => Cast::str( $each->get_meta( Options::ORDER_BUILD ) ),
				'kit'       => ItemRole::kit( $each ),
				'assembled' => OrderSnapshot::assembled( $each->get_meta( Options::ORDER_SNAPSHOT ) ),
			);
		}
		$waits = RefusedDeckBuild::of( $line->get_id(), $lines );
		$this->deliver( $found, static fn(): array => array( GraphicEmailLines::refused( ReviewWords::told( $reason ), $refunded, $byHand ), ...GraphicEmailLines::next( $waits['rest'], $waits['assembled'] ) ) );
	}
}
