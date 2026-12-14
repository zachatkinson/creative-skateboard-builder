<?php
/**
 * A refused graphic's deck paid back by hand, on its order line.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PaidBack;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the payment method can't send a refund, a refusal records none, and the deck's refund is recorded once staff
 * mark it paid back (#330, #331, D-3176): the mark, and the refund recorded then (D-3252).
 *
 * @since 1.11.0
 */
interface PaidBackLines {

	/**
	 * A line's mark, or null where it has none.
	 *
	 * @since 1.11.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function paidBack( int $order, int $item ): ?PaidBack;

	/**
	 * Keep a line's mark.
	 *
	 * @since 1.11.0
	 *
	 * @param int      $order The order's ID.
	 * @param int      $item  The line's ID.
	 * @param PaidBack $paid  The mark.
	 */
	public function keep( int $order, int $item, PaidBack $paid ): void;

	/**
	 * Take a line's mark back, where the refund kept with it wasn't recorded (D-3290).
	 *
	 * @since 1.11.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function forget( int $order, int $item ): void;

	/**
	 * Record the refund of what is left of a line, its total and its tax at each rate, as paid back by hand: never
	 * sent through the payment method, and putting nothing back in stock, which the refusal did (D-3251).
	 *
	 * @since 1.11.0
	 *
	 * @param int    $order  The order's ID.
	 * @param int    $item   The line's ID.
	 * @param string $reason Why, as the refund keeps it.
	 * @return string|null Null once recorded, or where nothing is left; else why not, as WooCommerce said it, or empty.
	 */
	public function record( int $order, int $item, string $reason ): ?string;

	/**
	 * The lines of an order that one of its refunds covered and left nothing to refund of, by their IDs: a refund made
	 * another way than the mark, on the order screen or through the REST API, of a line staff paid back.
	 *
	 * @since 1.11.0
	 *
	 * @param int $order  The order's ID.
	 * @param int $refund The refund's ID.
	 * @return list<int>
	 */
	public function settled( int $order, int $refund ): array;
}
