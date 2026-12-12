<?php
/**
 * The graphics on an order's deck lines, and staff's review of each.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each order line's graphic and its review, read and written through WooCommerce's orders (D-2206, D-2207).
 *
 * @since 1.10.0
 */
interface GraphicReviews {

	/**
	 * Each line of an order that carries a graphic, by the line's ID.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @return array<int, array{line: GraphicLine, review: Review, print: string}>
	 */
	public function lines( int $order ): array;

	/**
	 * Keep staff's decision on a line.
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order  The order's ID.
	 * @param int    $item   The line's ID.
	 * @param Review $review The decision.
	 */
	public function decide( int $order, int $item, Review $review ): void;

	/**
	 * Whether a refund of what is left of a line would be recorded but not sent: something is left to refund, and the
	 * payment's gateway can't send it, so staff pay it back (walkthrough D-7, D-2826). Asked before the refund.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function byHand( int $order, int $item ): bool;

	/**
	 * Refund what is left of a line, its total and its tax at each rate, and nothing else of the order: through the
	 * payment's gateway where it refunds, and by hand where it doesn't, with a note for staff saying so (D-2497).
	 * Whether WooCommerce made the refund.
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order  The order's ID.
	 * @param int    $item   The line's ID.
	 * @param string $reason Why, as the refund keeps it.
	 * @param string $byHand The note for staff where the gateway can't send it.
	 * @return string|null Null once refunded; else why not, as WooCommerce or the gateway said it, or empty (D-2693).
	 */
	public function refund( int $order, int $item, string $reason, string $byHand ): ?string;

	/**
	 * Keep the name of the print file made for a line.
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order The order's ID.
	 * @param int    $item  The line's ID.
	 * @param string $file  The file's name in the private graphics folder.
	 */
	public function printed( int $order, int $item, string $file ): void;

	/**
	 * Add a note to the order: for staff, or for the shopper too.
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order    The order's ID.
	 * @param string $note     The note.
	 * @param bool   $customer Whether the shopper is told it.
	 */
	public function note( int $order, string $note, bool $customer ): void;

	/**
	 * Hold a line for a refusal, so a second request refunds nothing while the first does: false where another holds
	 * it. A hold older than five minutes, left by a request that stopped, is taken over (D-2691).
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 * @param int $now   Now, as a Unix time on the Clock.
	 */
	public function lock( int $order, int $item, int $now ): bool;

	/**
	 * Let go of a line held for a refusal.
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 * @param int $item  The line's ID.
	 */
	public function unlock( int $order, int $item ): void;

	/**
	 * Whether the order is paid, as WooCommerce has it, so a refusal has something to refund (D-2692).
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 */
	public function paid( int $order ): bool;

	/**
	 * Whether the order ended, cancelled, failed or refunded, so nothing of it prints (D-2692).
	 *
	 * @since 1.10.0
	 *
	 * @param int $order The order's ID.
	 */
	public function ended( int $order ): bool;
}
