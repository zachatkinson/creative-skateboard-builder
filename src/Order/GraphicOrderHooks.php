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
use CreativeBranding\SkateboardBuilder\Service\GraphicLead;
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
			if ( null !== $this->lead ) {
				GraphicLineLead::keep( $item, ( $this->lead )()->shop() );
			}
		}
	}

	/**
	 * The order holds each graphic its lines carry.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $order The order.
	 */
	public function hold( mixed $order ): void {
		if ( $order instanceof WC_Order ) {
			( $this->taken )()->by( $order->get_id(), GraphicOrderLine::tokens( $order ) );
		}
	}
}
