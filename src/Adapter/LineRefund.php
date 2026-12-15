<?php
/**
 * What is left of an order's line, refunded through WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use WC_Order;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one refund of a line, through `wc_create_refund()` (includes/wc-order-functions.php:570 in WooCommerce 11.3.1),
 * as the order screen's Refund makes it: what is left of the line's total and of its tax at each rate, and nothing
 * else of the order (D-2497). A refusal's refund (`WooLineRefunds`, D-2206) and the one recorded when staff mark a
 * refusal paid back by hand (`WooPaidBackLines`, D-3252) are both made here, moved out of `WooLineRefunds`. Neither
 * puts the line back in stock: the refusal does that, once (D-3251).
 *
 * @since 1.11.0
 */
final class LineRefund {

	/**
	 * What is left of the line after any refund made before: its total, and its tax keyed by the rate's ID, as
	 * wc_create_refund() takes them, so the line is refunded once in all (D-2497).
	 *
	 * @since 1.11.0
	 *
	 * @param WC_Order              $found The order.
	 * @param WC_Order_Item_Product $line  The line.
	 * @param int                   $item  The line's ID.
	 * @return array{0: float, 1: array<int|string, float>}
	 */
	public static function left( WC_Order $found, WC_Order_Item_Product $line, int $item ): array {
		$total = (float) $line->get_total() - abs( (float) $found->get_total_refunded_for_item( $item ) );
		$taxes = $line->get_taxes()['total'] ?? null;
		$left  = array();
		foreach ( is_array( $taxes ) ? $taxes : array() as $rate => $tax ) {
			$left[ $rate ] = ( is_numeric( $tax ) ? (float) $tax : 0.0 ) - abs( (float) $found->get_tax_refunded_for_item( $item, (int) $rate ) );
		}
		return array( $total, $left );
	}

	/**
	 * How much of the line is left to refund, its total and its tax together: above 0 while anything is owed, and 0 or
	 * less for a free deck or one refunded already. The one home of that sum (the 1.11.0 audit's ALL-E-2, D-3403).
	 *
	 * @since 1.11.0
	 *
	 * @param WC_Order              $found The order.
	 * @param WC_Order_Item_Product $line  The line.
	 * @param int                   $item  The line's ID.
	 */
	public static function owed( WC_Order $found, WC_Order_Item_Product $line, int $item ): float {
		[ $total, $left ] = self::left( $found, $line, $item );
		return $total + array_sum( $left );
	}

	/**
	 * Refund what is left of the line, sent through the payment's gateway or recorded alone.
	 *
	 * @since 1.11.0
	 *
	 * @param WC_Order              $found  The order.
	 * @param WC_Order_Item_Product $line   The line.
	 * @param int                   $item   The line's ID.
	 * @param string                $reason Why, as the refund keeps it.
	 * @param bool                  $sends  Whether the gateway sends it, or it is recorded alone.
	 * @return string|null Null once refunded, or where nothing is left; else what WooCommerce or the gateway said.
	 */
	public static function make( WC_Order $found, WC_Order_Item_Product $line, int $item, string $reason, bool $sends ): ?string {
		$amount = self::owed( $found, $line, $item );
		if ( $amount <= 0 ) {
			// Nothing to give back: a free deck, or one refunded already.
			return null;
		}
		[ $total, $left ] = self::left( $found, $line, $item );
		$refund           = wc_create_refund(
			array(
				'amount'         => wc_format_decimal( $amount, wc_get_price_decimals() ),
				'reason'         => $reason,
				'order_id'       => $found->get_id(),
				'line_items'     => array(
					$item => array(
						'qty'          => max( 0, $line->get_quantity() - abs( $found->get_qty_refunded_for_item( $item ) ) ),
						'refund_total' => $total,
						'refund_tax'   => $left,
					),
				),
				'refund_payment' => $sends,
				'restock_items'  => false,
			)
		);
		// What WooCommerce or the gateway said, for staff's note (A4's audit, F5, D-2693).
		return is_wp_error( $refund ) ? $refund->get_error_message() : null;
	}
}
