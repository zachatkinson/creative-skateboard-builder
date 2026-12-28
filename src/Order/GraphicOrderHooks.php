<?php
/**
 * A deck with the shopper's own graphic keeps it on its order line, and the order holds the graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\GraphicsToApprove;
use CreativeBranding\SkateboardBuilder\Service\GraphicLead;
use CreativeBranding\SkateboardBuilder\Service\GraphicPayBack;
use CreativeBranding\SkateboardBuilder\Service\GraphicRelease;
use CreativeBranding\SkateboardBuilder\Service\GraphicTaken;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The deck's order line keeps its cart line's graphic, private, with a review waiting for staff; nothing prints until
 * staff approve it (D-2205, D-2206). Once the order is saved, it holds each graphic its lines carry, so that the
 * graphic is kept for the order (D-2103); when it is cancelled, fails or is refunded it lets them go, and when it comes
 * back it holds them again (D-2448, D-2507).
 *
 * @since 1.10.0
 */
final class GraphicOrderHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicTaken   $taken   Holds each graphic an order's lines carry for the order, and names one
	 *                                           uploaded before 1.10.0 by its stem (D-2103, D-2707).
	 * @param Closure(): GraphicRelease $release Lets an order's graphics go when it ends, and holds them when it comes back.
	 */
	public function __construct( private Closure $taken, private Closure $release ) {}

	/**
	 * Knows the days a one-off deck adds, from 1.11.0, given by the container through `withLead()`. Without it the
	 * deck's line keeps no days.
	 *
	 * @var (Closure(): GraphicLead)|null
	 */
	private ?Closure $lead = null;

	/**
	 * These hooks, with the deck's order line keeping the days its graphic adds (#344, D-3250).
	 *
	 * @since 1.11.0
	 *
	 * @param Closure(): GraphicLead $lead Knows the days, asked only where a line keeps a graphic.
	 */
	public function withLead( Closure $lead ): self {
		$hooks       = clone $this;
		$hooks->lead = $lead;
		return $hooks;
	}

	/**
	 * Marks a refused deck paid back when the order's refund settles it, from 1.11.0, given by the container through
	 * `withPayBack()` (D-3252). Without it a refund marks nothing.
	 *
	 * @var (Closure(): GraphicPayBack)|null
	 */
	private ?Closure $payBack = null;

	/**
	 * These hooks, with a refund made on the order screen, or through the REST API, in place of Mark as paid back
	 * marking a refused deck the shop owed by hand, so the box and the ticket stop asking (#330, #331, D-3252). Here,
	 * not on a hookable of its own, as the order's life touching the deck's line, and inside the boot's ceiling (D-2498).
	 *
	 * @since 1.11.0
	 *
	 * @param Closure(): GraphicPayBack $payBack Marks a line paid back, asked only on a refund.
	 */
	public function withPayBack( Closure $payBack ): self {
		$hooks          = clone $this;
		$hooks->payBack = $payBack;
		return $hooks;
	}

	/**
	 * Writes an order's flag for a graphic waiting for staff, from 1.14.0, given by the container through
	 * `withApprove()` (#391, D-4070). Without it an order placed is not marked, and the update's migration marks it.
	 *
	 * @var (Closure(): GraphicsToApprove)|null
	 */
	private ?Closure $approve = null;

	/**
	 * These hooks, with an order whose lines carry a graphic marked as it is placed, so the Overview and the Orders
	 * list find it (#391, D-4070). Here, as the order's holding its graphics is, and inside the boot's ceiling (D-2498).
	 *
	 * @since 1.14.0
	 *
	 * @param Closure(): GraphicsToApprove $approve Writes the order's flag, asked only as an order is placed.
	 */
	public function withApprove( Closure $approve ): self {
		$hooks          = clone $this;
		$hooks->approve = $approve;
		return $hooks;
	}

	/**
	 * Attach hooks.
	 *
	 * @since 1.10.0
	 */
	public function register(): void {
		// includes/class-wc-checkout.php:612, which src/StoreApi/Utilities/OrderController.php:845 also runs; after OrderHooks.
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'item' ), 20, 3 );
		// The order is saved, and its items have IDs, as OrderHooks ties its builds (D-131).
		add_action( 'woocommerce_checkout_order_created', array( $this, 'hold' ), 20, 1 );
		add_action( 'woocommerce_store_api_checkout_update_order_meta', array( $this, 'hold' ), 20, 1 );
		add_action( 'woocommerce_store_api_checkout_order_processed', array( $this, 'hold' ), 20, 1 );
		// includes/class-wc-order.php:480, once the order is saved in its new status (D-2448, D-2507).
		add_action( 'woocommerce_order_status_changed', array( $this, 'changed' ), 10, 3 );
		if ( null !== $this->payBack ) {
			// includes/wc-order-functions.php:763 in WooCommerce 11.3.1, once a refund is made and saved (D-3252).
			add_action( 'woocommerce_order_refunded', array( $this, 'refunded' ), 10, 2 );
		}
	}

	/**
	 * An order was refunded.
	 *
	 * @since 1.11.0
	 *
	 * @param mixed $order  The order's ID.
	 * @param mixed $refund The refund's ID.
	 */
	public function refunded( mixed $order, mixed $refund = 0 ): void {
		if ( null !== $this->payBack && is_numeric( $order ) && is_numeric( $refund ) ) {
			( $this->payBack )()->settled( (int) $order, (int) $refund, get_current_user_id() );
		}
	}

	/**
	 * An order's status changed.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $order The order's ID.
	 * @param mixed $from  The status it was in, without `wc-`.
	 * @param mixed $to    The status it is in now.
	 */
	public function changed( mixed $order, mixed $from = '', mixed $to = '' ): void {
		if ( is_numeric( $order ) && is_string( $from ) && is_string( $to ) ) {
			( $this->release )()->changed( (int) $order, $from, $to );
		}
	}

	/**
	 * An order line made from a deck's cart line that carries a graphic keeps it, with its review waiting, and from
	 * 1.11.0 the days it adds.
	 *
	 * @since 1.10.0
	 * @since 1.11.0 The days it adds (#344, D-3250).
	 *
	 * @param mixed $item   The order item.
	 * @param mixed $key    The line's cart key.
	 * @param mixed $values The cart item.
	 */
	public function item( mixed $item, mixed $key = '', mixed $values = null ): void {
		unset( $key );
		if ( $item instanceof WC_Order_Item_Product && is_array( $values ) ) {
			GraphicOrderLine::keep( $item, $values[ GraphicLineKeys::CART ] ?? null );
			// The shop's days are a read of its settings: asked only for a line that keeps a graphic (ROT-S-13).
			if ( null !== $this->lead && null !== ItemGraphic::of( $item ) ) {
				GraphicLineLead::keep( $item, ( $this->lead )()->shop() );
			}
		}
	}

	/**
	 * The order holds each graphic its lines carry, and from 1.14.0 is marked while one waits for staff.
	 *
	 * @since 1.10.0
	 * @since 1.14.0 Marked (#391, D-4070).
	 *
	 * @param mixed $order The order.
	 */
	public function hold( mixed $order ): void {
		if ( $order instanceof WC_Order ) {
			$tokens = GraphicOrderLine::tokens( $order );
			( $this->taken )()->by( $order->get_id(), $tokens );
			if ( null !== $this->approve && array() !== $tokens ) {
				( $this->approve )()->mark( $order->get_id() );
			}
		}
	}
}
