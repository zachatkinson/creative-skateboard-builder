<?php
/**
 * The orders with a shopper's graphic waiting for staff, through WooCommerce's orders.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ToApprove;
use CreativeBranding\SkateboardBuilder\Port\GraphicsToApprove;
use CreativeBranding\SkateboardBuilder\Support\ReviewMeta;
use CreativeBranding\SkateboardBuilder\Support\ToApproveKeys;
use DateTimeImmutable;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4070): `wc_get_orders()` with the flag's key and value, which WooCommerce answers from its own tables with
 * HPOS on (src/Internal/DataStores/Orders/OrdersTableQuery.php:321 in 11.4.0) and through `WP_Query` with it off. Its
 * default statuses already leave out checkout drafts and the bin (includes/class-wc-order-query.php:27); the placed ones
 * are `ToApprove::listed()`. An order whose flag no line bears out, as one whose deck line was taken off by hand, is
 * marked again as it is listed, and left out.
 *
 * @since 1.14.0
 */
final class WooGraphicsToApprove implements GraphicsToApprove {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 *
	 * @param int $order The order's ID.
	 */
	public function mark( int $order ): void {
		$found = wc_get_order( $order );
		if ( $found instanceof WC_Order ) {
			WooWaitingMark::write( $found );
		}
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 */
	public function count(): int {
		$found = wc_get_orders(
			self::query(
				array(
					'limit'    => 1,
					'paginate' => true,
					'return'   => 'ids',
				)
			)
		);
		return is_object( $found ) && isset( $found->total ) && is_numeric( $found->total ) ? (int) $found->total : 0;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 *
	 * @param int $most How many at most.
	 * @return list<array{order: int, number: string, edit: string, placed: DateTimeImmutable|null, decks: list<string>}>
	 */
	public function orders( int $most ): array {
		$found  = wc_get_orders(
			self::query(
				array(
					'limit'   => $most,
					'orderby' => 'ID',
					'order'   => 'ASC',
				)
			)
		);
		$listed = array();
		foreach ( is_array( $found ) ? $found : array() as $order ) {
			if ( ! $order instanceof WC_Order ) {
				continue;
			}
			$decks = self::decks( $order );
			if ( array() === $decks ) {
				WooWaitingMark::write( $order );
				continue;
			}
			$placed   = $order->get_date_paid() ?? $order->get_date_created();
			$placed   = null === $placed ? false : DateTimeImmutable::createFromFormat( 'U', (string) $placed->getTimestamp() );
			$listed[] = array(
				'order'  => $order->get_id(),
				'number' => $order->get_order_number(),
				'edit'   => $order->get_edit_order_url(),
				'placed' => false === $placed ? null : $placed,
				'decks'  => $decks,
			);
		}
		return $listed;
	}

	/**
	 * The query's arguments: the placed orders that bear the flag, with these.
	 *
	 * @param array<string, int|string|bool> $with The page's arguments.
	 * @return array<string, mixed>
	 */
	private static function query( array $with ): array {
		return $with + array(
			'type'         => 'shop_order',
			'status'       => ToApprove::listed( array_keys( wc_get_order_statuses() ) ),
			// The shortcut, not `meta_query`, which the posts table's store refuses (includes/data-stores/
			// class-wc-order-data-store-cpt.php:1151 in 11.4.0); HPOS reads it as one (OrdersTableQuery.php:323).
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- On the Overview alone: a key few orders carry, and only while staff owe a decision.
			'meta_key'     => ToApproveKeys::META,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As the key.
			'meta_value'   => '1',
			'meta_compare' => '=',
		);
	}

	/**
	 * The names of the order's decks whose graphic waits, in the order's order.
	 *
	 * @param WC_Order $order The order.
	 * @return list<string>
	 */
	private static function decks( WC_Order $order ): array {
		$decks = array();
		foreach ( $order->get_items() as $item ) {
			if ( ToApprove::waits( ReviewMeta::of( $item ) ) ) {
				$decks[] = $item->get_name();
			}
		}
		return $decks;
	}
}
