<?php
/**
 * The orders that hold shoppers' graphics, through WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderEnd;
use CreativeBranding\SkateboardBuilder\Port\GraphicOrderEnds;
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
final class WooGraphicOrders implements GraphicOrders, GraphicOrderEnds {

	/**
	 * The orders the last `held()` asked for, and those it found by ID, so `ended()` for the same orders reads none
	 * again: the purge asks both of a page's orders, one after the other (the 1.10.0 audit's PERF-7). Each `ended()`
	 * lets them go.
	 *
	 * @var array{list<int>, array<int, WC_Order>}|null
	 */
	private ?array $read = null;

	/**
	 * {@inheritDoc}
	 *
	 * One query for all through `wc_get_orders()`, every status a shop's order may hold, the bin's among them, as
	 * `wc_get_order()` finds one there (COH-14, D-2289). The orders asked for by `post__in`, which HPOS's query maps
	 * to its `id` (`OrdersTableQuery.php:278`) and the posts table's passes to `WP_Query`: an order query has no
	 * `include`, and with it read the newest orders instead (D-2508).
	 *
	 * @since 1.9.0
	 *
	 * @param list<int> $orders The orders' IDs.
	 * @return array<int, DateTimeImmutable|null>
	 */
	public function held( array $orders ): array {
		if ( array() === $orders ) {
			return array(); // WooCommerce drops an empty `post__in`, and would read any orders.
		}
		$found = wc_get_orders(
			array(
				'post__in' => $orders,
				'type'     => 'shop_order',
				'status'   => array_merge( array_keys( wc_get_order_statuses() ), array( 'trash' ) ),
				'limit'    => count( $orders ),
			)
		);
		$held  = array();
		$read  = array();
		foreach ( is_array( $found ) ? $found : array() as $order ) {
			if ( $order instanceof WC_Order ) {
				$date                     = $order->get_date_completed();
				$held[ $order->get_id() ] = null === $date ? null : DateTimeImmutable::createFromInterface( $date );
				$read[ $order->get_id() ] = $order;
			}
		}
		$this->read = array( $orders, $read );
		return $held;
	}

	/**
	 * {@inheritDoc}
	 *
	 * One query, as `held()`, for the orders cancelled, failed or refunded, by the one list of those statuses; when each
	 * was last changed is WooCommerce's modified date (A4's audit, A-5, D-2690). The bin's orders are not among them:
	 * a binned order holds its graphic as it did until the bin is emptied (the release audit's UPD-8, D-2837).
	 *
	 * @since 1.10.0
	 *
	 * @param list<int> $orders The orders' IDs.
	 * @return array<int, DateTimeImmutable>
	 */
	public function ended( array $orders ): array {
		[ $asked, $read ] = $this->read ?? array( array(), array() );
		$this->read       = null;
		if ( array() === $orders ) {
			return array(); // As held(): WooCommerce drops an empty `post__in`.
		}
		if ( array() === array_diff( $orders, $asked ) ) {
			// Each was asked of held() just now, so what it found answers; one it did not find is no order (PERF-7).
			$found = array_filter( array_intersect_key( $read, array_flip( $orders ) ), static fn( WC_Order $order ): bool => OrderEnd::is( $order->get_status() ) );
			return self::changed( $found );
		}
		$found = wc_get_orders(
			array(
				'post__in' => $orders,
				'type'     => 'shop_order',
				'status'   => array_map( static fn( string $status ): string => 'wc-' . $status, OrderEnd::STATUSES ),
				'limit'    => count( $orders ),
			)
		);
		return self::changed( is_array( $found ) ? $found : array() );
	}

	/**
	 * When each ended order was last changed, by its ID.
	 *
	 * @param array<mixed> $found The orders.
	 * @return array<int, DateTimeImmutable>
	 */
	private static function changed( array $found ): array {
		$ended = array();
		foreach ( $found as $order ) {
			$changed = $order instanceof WC_Order ? $order->get_date_modified() : null;
			if ( null !== $changed ) {
				$ended[ $order->get_id() ] = DateTimeImmutable::createFromInterface( $changed );
			}
		}
		return $ended;
	}
}
