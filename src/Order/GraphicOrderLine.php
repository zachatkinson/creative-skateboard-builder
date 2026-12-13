<?php
/**
 * The graphic an order's deck line carries, as WooCommerce's order item keeps it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What an order's line keeps of the graphic on its deck, written as the order is made and read once it is saved.
 * `GraphicOrderHooks` wrote and read the line's meta itself (the cohesion review's P-8, D-3025).
 *
 * @since 1.10.0
 */
final class GraphicOrderLine {

	/**
	 * An order line made from a deck's cart line that carries a graphic keeps it, private, with its review waiting
	 * for staff (D-2205, D-2206). A cart line that carries none leaves the order's line as it is.
	 *
	 * @since 1.10.0
	 *
	 * @param WC_Order_Item_Product $item    The order's line.
	 * @param mixed                 $carried What the cart line carries under `GraphicLineKeys::CART`.
	 */
	public static function keep( WC_Order_Item_Product $item, mixed $carried ): void {
		$line = GraphicLine::read( $carried );
		if ( null === $line ) {
			return;
		}
		$item->add_meta_data( GraphicLineKeys::LINE, $line->toArray(), true );
		$item->add_meta_data( GraphicLineKeys::REVIEW, Review::pending()->toArray(), true );
	}

	/**
	 * The graphics the order's lines carry, in the lines' order.
	 *
	 * @since 1.10.0
	 *
	 * @param WC_Order $order The order.
	 * @return list<string>
	 */
	public static function tokens( WC_Order $order ): array {
		$tokens = array();
		foreach ( $order->get_items() as $item ) {
			$line = GraphicLine::read( $item->get_meta( GraphicLineKeys::LINE, true ) );
			if ( null !== $line ) {
				$tokens[] = $line->token;
			}
		}
		return $tokens;
	}
}
