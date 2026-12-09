<?php
/**
 * A deck with the shopper's own graphic keeps it on its order line, and the order holds the graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\GraphicHolds;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The deck's order line keeps its cart line's graphic, private, with a review waiting for staff; nothing prints until
 * staff approve it (D-2205, D-2206). Once the order is saved, it holds each graphic its lines carry, so that the
 * graphic is kept for the order (D-2103).
 *
 * @since 1.10.0
 */
final class GraphicOrderHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param Closure(): GraphicHolds $holds Ties a graphic to its order.
	 */
	public function __construct( private Closure $holds ) {}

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
	}

	/**
	 * An order line made from a deck's cart line that carries a graphic keeps it, with its review waiting.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $item   The order item.
	 * @param mixed $key    The line's cart key.
	 * @param mixed $values The cart item.
	 */
	public function item( mixed $item, mixed $key = '', mixed $values = null ): void {
		unset( $key );
		$line = is_array( $values ) ? GraphicLine::read( $values[ GraphicLineKeys::CART ] ?? null ) : null;
		if ( ! $item instanceof WC_Order_Item_Product || null === $line ) {
			return;
		}
		$item->add_meta_data( GraphicLineKeys::LINE, $line->toArray(), true );
		$item->add_meta_data( GraphicLineKeys::REVIEW, Review::pending()->toArray(), true );
	}

	/**
	 * The order holds each graphic its lines carry.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $order The order.
	 */
	public function hold( mixed $order ): void {
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		foreach ( $order->get_items() as $item ) {
			$line = GraphicLine::read( $item->get_meta( GraphicLineKeys::LINE, true ) );
			if ( null !== $line ) {
				( $this->holds )()->hold( $line->token, $order->get_id() );
			}
		}
	}
}
