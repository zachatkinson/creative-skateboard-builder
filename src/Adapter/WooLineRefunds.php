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
use WC_Payment_Gateway;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Refunds a line through `wc_create_refund()` (includes/wc-order-functions.php), as the order screen's Refund does:
 * through the gateway where it can refund this order, and recorded by hand where it can't (D-2206). Split from
 * `WooGraphicReviews` (the release audit's COH-P P-12, D-3021). The refund itself is `LineRefund`'s from 1.11.0, which
 * the mark of a refusal paid back by hand makes too (D-3252).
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
		[ $total, $left ] = LineRefund::left( $found, $line, $item );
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
		[ $total, $left ] = LineRefund::left( $found, $line, $item );
		if ( $total + array_sum( $left ) <= 0 ) {
			// Nothing to give back: a free deck, or one refunded already.
			return null;
		}
		$sends  = self::sends( $found );
		$failed = LineRefund::make( $found, $line, $item, $reason, $sends );
		if ( null === $failed && ! $sends ) {
			$found->add_order_note( $byHand );
		}
		return $failed;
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
