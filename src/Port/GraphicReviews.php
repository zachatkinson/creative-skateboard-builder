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
 * Each order line's graphic and its review, read and written through WooCommerce's orders (D-2206, D-2207). A line's
 * refund is `LineRefunds`', an order's notes `OrderNotes`' and whether it is paid or ended `OrderStanding`'s (the
 * release audit's COH-P P-12, D-3021).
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
	 * Keep the name of the print file made for a line.
	 *
	 * @since 1.10.0
	 *
	 * @param int    $order The order's ID.
	 * @param int    $item  The line's ID.
	 * @param string $file  The file's name in the private graphics folder.
	 */
	public function printed( int $order, int $item, string $file ): void;
}
