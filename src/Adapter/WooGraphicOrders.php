<?php
/**
 * The orders that hold shoppers' graphics, through WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\GraphicOrders;
use DateTimeImmutable;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Orders through WooCommerce's CRUD, so HPOS and the posts table answer alike. An order is completed when its status
 * is, from the date WooCommerce kept then; one moved on from completed, as to refunded, keeps that date.
 *
 * @since 1.9.0
 */
final class WooGraphicOrders implements GraphicOrders {

	/**
	 * {@inheritDoc}
	 *
	 * One query for all through `wc_get_orders()`, every status a shop's order may hold, the bin's among them, as
	 * `wc_get_order()` finds one there (COH-14, D-2289).
	 *
	 * @since 1.9.0
	 *
	 * @param list<int> $orders The orders' IDs.
	 * @return array<int, DateTimeImmutable|null>
	 */
	public function held( array $orders ): array {
		$found = wc_get_orders(
			array(
				'include' => $orders,
				'type'    => 'shop_order',
				'status'  => array_merge( array_keys( wc_get_order_statuses() ), array( 'trash' ) ),
				'limit'   => count( $orders ),
			)
		);
		$held  = array();
		foreach ( is_array( $found ) ? $found : array() as $order ) {
			if ( $order instanceof WC_Order ) {
				$date                     = $order->get_date_completed();
				$held[ $order->get_id() ] = null === $date ? null : DateTimeImmutable::createFromInterface( $date );
			}
		}
		return $held;
	}
}
