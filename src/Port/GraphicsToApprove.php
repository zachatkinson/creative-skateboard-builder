<?php
/**
 * The orders with a shopper's graphic waiting for staff.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use DateTimeImmutable;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4065, D-4070): the flag a graphic's review sets and clears on its order, and the orders it lists, through
 * WooCommerce's orders with HPOS on or off.
 *
 * @since 1.14.0
 */
interface GraphicsToApprove {

	/**
	 * Write the order's flag from its lines as they stand: set while a line waits for staff, cleared once none does.
	 *
	 * @since 1.14.0
	 *
	 * @param int $order The order's ID.
	 */
	public function mark( int $order ): void;

	/**
	 * How many placed orders wait for staff.
	 *
	 * @since 1.14.0
	 */
	public function count(): int;

	/**
	 * The placed orders that wait for staff, the oldest first (by ID, as two made in one second have one date): each with its number, its screen's address, when it was
	 * placed and the names of its decks that wait.
	 *
	 * @since 1.14.0
	 *
	 * @param int $most How many at most.
	 * @return list<array{order: int, number: string, edit: string, placed: DateTimeImmutable|null, decks: list<string>}>
	 */
	public function orders( int $most ): array;
}
