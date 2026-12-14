<?php
/**
 * A refused graphic's deck paid back by hand, through WooCommerce's order lines.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PaidBack;
use CreativeBranding\SkateboardBuilder\Port\PaidBackLines;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\DeckLineKeys;
use WC_Order;
use WC_Order_Refund;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The mark in the deck's line's `_cbuild_graphic_paid_back`, through the order item's CRUD, with HPOS on or off, and
 * the refund recorded through `LineRefund` without the gateway (#330, #331, D-3252).
 *
 * @since 1.11.0
 */
final class WooPaidBackLines implements PaidBackLines {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.11.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function paidBack( int $order, int $item ): ?PaidBack {
		$line = WooOrderLine::of( $order, $item );
		return null === $line ? null : PaidBack::read( $line->get_meta( DeckLineKeys::PAID_BACK, true ) );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.11.0
	 *
	 * @param int      $order The order's ID.
	 * @param int      $item  The line's ID.
	 * @param PaidBack $paid  The mark.
	 */
	public function keep( int $order, int $item, PaidBack $paid ): void {
		$line = WooOrderLine::of( $order, $item );
		if ( null !== $line ) {
			$line->update_meta_data( DeckLineKeys::PAID_BACK, $paid->toArray() );
			$line->save();
		}
	}

	/**
	 * Take a line's mark back.
	 *
	 * @since 1.11.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function forget( int $order, int $item ): void {
		$line = WooOrderLine::of( $order, $item );
		if ( null !== $line ) {
			$line->delete_meta_data( DeckLineKeys::PAID_BACK );
			$line->save();
		}
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.11.0
	 *
	 * @param int    $order  The order's ID.
	 * @param int    $item   The line's ID.
	 * @param string $reason Why.
	 */
	public function record( int $order, int $item, string $reason ): ?string {
		$found = wc_get_order( $order );
		$line  = WooOrderLine::of( $order, $item );
		if ( ! $found instanceof WC_Order || null === $line ) {
			return '';
		}
		// Paid back already, so never sent through the payment method, whatever it can do now.
		return LineRefund::make( $found, $line, $item, $reason, false );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.11.0
	 *
	 * @param int $order  The order's ID.
	 * @param int $refund The refund's ID.
	 * @return list<int>
	 */
	public function settled( int $order, int $refund ): array {
		$found = wc_get_order( $order );
		$made  = wc_get_order( $refund );
		if ( ! $found instanceof WC_Order || ! $made instanceof WC_Order_Refund || $made->get_parent_id() !== $order ) {
			return array();
		}
		$settled = array();
		foreach ( $made->get_items() as $refunded ) {
			$item = Cast::int( $refunded->get_meta( '_refunded_item_id', true ) );
			$line = WooOrderLine::of( $order, $item );
			if ( null === $line ) {
				continue;
			}
			[ $total, $left ] = LineRefund::left( $found, $line, $item );
			if ( $total + array_sum( $left ) <= 0 ) {
				$settled[] = $item;
			}
		}
		return $settled;
	}
}
