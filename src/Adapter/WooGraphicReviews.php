<?php
/**
 * The graphics on an order's deck lines, through WooCommerce's orders.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use WC_Order;
use WC_Order_Item_Product;
use WC_Payment_Gateway;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes the deck lines' meta through the order's CRUD, with HPOS on or off, and refunds a line through
 * `wc_create_refund()` (includes/wc-order-functions.php), as the order screen's Refund does: through the gateway where
 * it can refund this order, and recorded by hand where it can't (D-2206).
 *
 * @since 1.10.0
 */
final class WooGraphicReviews implements GraphicReviews {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @return array<int, array{line: GraphicLine, review: Review, print: string}>
	 */
	public function lines( int $order ): array {
		$found = wc_get_order( $order );
		$lines = array();
		if ( ! $found instanceof WC_Order ) {
			return $lines;
		}
		foreach ( $found->get_items() as $id => $item ) {
			$line   = GraphicLine::read( $item->get_meta( GraphicLineKeys::LINE, true ) );
			$review = Review::read( $item->get_meta( GraphicLineKeys::REVIEW, true ) );
			if ( null !== $line && null !== $review ) {
				$lines[ (int) $id ] = array(
					'line'   => $line,
					'review' => $review,
					'print'  => Cast::str( $item->get_meta( GraphicLineKeys::PRINT, true ) ),
				);
			}
		}
		return $lines;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order  The order's ID.
	 * @param int    $item   The line's ID.
	 * @param Review $review The decision.
	 */
	public function decide( int $order, int $item, Review $review ): void {
		$line = self::item( $order, $item );
		if ( null !== $line ) {
			$line->update_meta_data( GraphicLineKeys::REVIEW, $review->toArray() );
			$line->save();
		}
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order  The order's ID.
	 * @param int    $item   The line's ID.
	 * @param string $reason Why.
	 */
	public function refund( int $order, int $item, string $reason ): bool {
		$found = wc_get_order( $order );
		$line  = self::item( $order, $item );
		if ( ! $found instanceof WC_Order || null === $line ) {
			return false;
		}
		// Keyed by the tax rate's ID, as wc_create_refund() takes them.
		$taxes = $line->get_taxes()['total'] ?? null;
		$taxes = array_map( static fn( mixed $tax ): float => is_numeric( $tax ) ? (float) $tax : 0.0, is_array( $taxes ) ? $taxes : array() );
		$total = (float) $line->get_total() + array_sum( $taxes ) - abs( (float) $found->get_total_refunded_for_item( $item ) );
		if ( $total <= 0 ) {
			// Nothing to give back: a free deck, or one refunded already.
			return true;
		}
		$gateway = WC()->payment_gateways()->payment_gateways()[ $found->get_payment_method() ] ?? null;
		$refund  = wc_create_refund(
			array(
				'amount'         => wc_format_decimal( $total, wc_get_price_decimals() ),
				'reason'         => $reason,
				'order_id'       => $order,
				'line_items'     => array(
					$item => array(
						'qty'          => $line->get_quantity(),
						'refund_total' => (float) $line->get_total(),
						'refund_tax'   => $taxes,
					),
				),
				'refund_payment' => $gateway instanceof WC_Payment_Gateway && $gateway->can_refund_order( $found ),
				'restock_items'  => false,
			)
		);
		return ! is_wp_error( $refund );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order The order's ID.
	 * @param int    $item  The line's ID.
	 * @param string $file  The file's name.
	 */
	public function printed( int $order, int $item, string $file ): void {
		$line = self::item( $order, $item );
		if ( null !== $line ) {
			$line->update_meta_data( GraphicLineKeys::PRINT, $file );
			$line->save();
		}
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order    The order's ID.
	 * @param string $note     The note.
	 * @param bool   $customer Whether the shopper is told it.
	 */
	public function note( int $order, string $note, bool $customer ): void {
		$found = wc_get_order( $order );
		if ( $found instanceof WC_Order ) {
			$found->add_order_note( $note, $customer ? 1 : 0 );
		}
	}

	/**
	 * An order's product line, or null where the order has no such line.
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	private static function item( int $order, int $item ): ?WC_Order_Item_Product {
		$found = wc_get_order( $order );
		$line  = $found instanceof WC_Order ? $found->get_item( $item ) : false;
		return $line instanceof WC_Order_Item_Product && $line->get_order_id() === $order ? $line : null;
	}
}
