<?php
/**
 * An order's line refunded, through WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\LineRefunds;
use WC_Order;
use WC_Order_Item_Product;
use WC_Payment_Gateway;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Refunds a line through `wc_create_refund()` (includes/wc-order-functions.php), as the order screen's Refund does:
 * through the gateway where it can refund this order, and recorded by hand where it can't (D-2206). Split from
 * `WooGraphicReviews` (the release audit's COH-P P-12, D-3021).
 *
 * @since 1.10.0
 */
final class WooLineRefunds implements LineRefunds {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function byHand( int $order, int $item ): bool {
		$found = wc_get_order( $order );
		$line  = WooOrderLine::of( $order, $item );
		if ( ! $found instanceof WC_Order || null === $line ) {
			return false;
		}
		[ $total, $left ] = self::left( $found, $line, $item );
		return $total + array_sum( $left ) > 0 && ! self::sends( $found );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order  The order's ID.
	 * @param int    $item   The line's ID.
	 * @param string $reason Why.
	 * @param string $byHand The note for staff where the gateway can't send it.
	 */
	public function refund( int $order, int $item, string $reason, string $byHand ): ?string {
		$found = wc_get_order( $order );
		$line  = WooOrderLine::of( $order, $item );
		if ( ! $found instanceof WC_Order || null === $line ) {
			return '';
		}
		[ $total, $left ] = self::left( $found, $line, $item );
		$amount           = $total + array_sum( $left );
		if ( $amount <= 0 ) {
			// Nothing to give back: a free deck, or one refunded already.
			return null;
		}
		$sends  = self::sends( $found );
		$refund = wc_create_refund(
			array(
				'amount'         => wc_format_decimal( $amount, wc_get_price_decimals() ),
				'reason'         => $reason,
				'order_id'       => $order,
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
		if ( is_wp_error( $refund ) ) {
			// What WooCommerce or the gateway said, for staff's note (A4's audit, F5, D-2693).
			return $refund->get_error_message();
		}
		if ( ! $sends ) {
			$found->add_order_note( $byHand );
		}
		return null;
	}

	/**
	 * What is left of the line after any refund made before: its total, and its tax keyed by the rate's ID, as
	 * wc_create_refund() takes them, so the line is refunded once in all (D-2497).
	 *
	 * @param WC_Order              $found The order.
	 * @param WC_Order_Item_Product $line  The line.
	 * @param int                   $item  The line's ID.
	 * @return array{0: float, 1: array<int|string, float>}
	 */
	private static function left( WC_Order $found, WC_Order_Item_Product $line, int $item ): array {
		$total = (float) $line->get_total() - abs( (float) $found->get_total_refunded_for_item( $item ) );
		$taxes = $line->get_taxes()['total'] ?? null;
		$left  = array();
		foreach ( is_array( $taxes ) ? $taxes : array() as $rate => $tax ) {
			$left[ $rate ] = ( is_numeric( $tax ) ? (float) $tax : 0.0 ) - abs( (float) $found->get_tax_refunded_for_item( $item, (int) $rate ) );
		}
		return array( $total, $left );
	}

	/**
	 * Whether the order's payment gateway sends a refund itself.
	 *
	 * @param WC_Order $found The order.
	 */
	private static function sends( WC_Order $found ): bool {
		$gateway = WC()->payment_gateways()->payment_gateways()[ $found->get_payment_method() ] ?? null;
		return $gateway instanceof WC_Payment_Gateway && $gateway->can_refund_order( $found );
	}
}
