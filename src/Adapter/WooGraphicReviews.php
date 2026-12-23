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
use CreativeBranding\SkateboardBuilder\Support\ReviewMeta;
use WC_Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes the deck lines' meta through the order's CRUD, with HPOS on or off (D-2206). A line's refund is
 * `WooLineRefunds`', the order's notes `WooOrderNotes`' and whether it is paid or ended `WooOrderStanding`'s (the
 * release audit's COH-P P-12, D-3021).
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
			$review = Review::read( ReviewMeta::of( $item ) );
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
		$line = WooOrderLine::of( $order, $item );
		if ( null !== $line ) {
			$line->update_meta_data( GraphicLineKeys::REVIEW, $review->toArray() );
			$line->save();
			// From 1.14.0 the order's flag follows its lines, so the Overview and the Orders list read the decision (#391,
			// D-4070): every decision, staff's approval and refusal alike, is written here.
			( new WooGraphicsToApprove() )->mark( $order );
		}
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
		$line = WooOrderLine::of( $order, $item );
		if ( null !== $line ) {
			$line->update_meta_data( GraphicLineKeys::PRINT, $file );
			$line->save();
		}
	}
}
