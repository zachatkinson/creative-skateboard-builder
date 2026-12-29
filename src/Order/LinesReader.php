<?php
/**
 * An order's lines, read with a given answer to "is this product a kit?".
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use Closure;
use CreativeBranding\SkateboardBuilder\Service\OrderLine;
use CreativeBranding\SkateboardBuilder\Service\OrderReading;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads an order's product lines through the order's CRUD alone, so it is the same with HPOS on, off or syncing
 * (D-138). A line's product is asked whether it is a kit only where the line has no build's keys: that is how a kit's
 * line with no `_cbuild_id` is found (D-139). `OrderLines` asks `KitType::is()`, which loads the product; the orders
 * list asks the shop's kits' IDs, read once a request, so a page of orders loads no product a line (the 1.14.0
 * rotation read's ROT-S-2).
 *
 * @since 1.14.0
 */
final class LinesReader {

	/**
	 * Constructor.
	 *
	 * @since 1.14.0
	 *
	 * @param Closure(int): bool $kit Whether the product with this ID is a kit.
	 */
	public function __construct( private Closure $kit ) {}

	/**
	 * An order's builds, read from its lines as they are now.
	 *
	 * @since 1.14.0
	 *
	 * @param WC_Order $order The order.
	 */
	public function read( WC_Order $order ): OrderReading {
		return OrderReading::of( $this->of( $order ) );
	}

	/**
	 * An order's product lines, in the order's order.
	 *
	 * @since 1.14.0
	 *
	 * @param WC_Order $order The order.
	 * @return list<OrderLine>
	 */
	public function of( WC_Order $order ): array {
		$lines = array();
		foreach ( $order->get_items() as $id => $item ) {
			if ( ! $item instanceof WC_Order_Item_Product ) {
				continue;
			}
			$build    = Cast::str( $item->get_meta( Options::ORDER_BUILD ) );
			$snapshot = $item->get_meta( Options::ORDER_SNAPSHOT );
			$lines[]  = new OrderLine(
				(int) $id,
				0 === $item->get_variation_id() ? $item->get_product_id() : $item->get_variation_id(),
				(int) $item->get_quantity(),
				$item->get_name(),
				$build,
				ItemRole::of( $item ),
				Cast::str( $item->get_meta( Options::ORDER_SLOT ) ),
				'' === $build && ( $this->kit )( $item->get_product_id() ),
				'' === $snapshot ? null : $snapshot
			);
		}
		return $lines;
	}
}
