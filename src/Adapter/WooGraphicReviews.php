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
	 * How long a refusal holds its line at most, in seconds: past it, the request that held it stopped (D-2691).
	 */
	private const int HELD = 300;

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
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function byHand( int $order, int $item ): bool {
		$found = wc_get_order( $order );
		$line  = self::item( $order, $item );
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
		$line  = self::item( $order, $item );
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
	 * {@inheritDoc}
	 *
	 * An option of the line's own, added only where none is (`add_option()` inserts it or fails), so two requests can't
	 * both hold it; one older than `HELD` seconds was left by a request that stopped (D-2691).
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 * @param int $now   Now, as a Unix time on the Clock.
	 */
	public function lock( int $order, int $item, int $now ): bool {
		$key = self::held( $order, $item );
		if ( add_option( $key, $now, '', false ) ) {
			return true;
		}
		$since = get_option( $key );
		if ( is_numeric( $since ) && $now - (int) $since < self::HELD ) {
			return false;
		}
		// Taken over only from the value read, so of two requests that find it stale one takes it.
		return update_option( $key, $now, false ) && Cast::int( get_option( $key ) ) === $now;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function unlock( int $order, int $item ): void {
		delete_option( self::held( $order, $item ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 */
	public function paid( int $order ): bool {
		$found = wc_get_order( $order );
		return $found instanceof WC_Order && $found->is_paid();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 */
	public function ended( int $order ): bool {
		$found = wc_get_order( $order );
		return $found instanceof WC_Order && $found->has_status( array( 'cancelled', 'failed', 'refunded' ) );
	}

	/**
	 * The option that holds a line for a refusal.
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	private static function held( int $order, int $item ): string {
		return 'cbuild_refusing_' . $order . '_' . $item;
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
