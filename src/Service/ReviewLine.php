<?php
/**
 * One deck line's graphic review, read from its order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Review;
use CreativeBranding\SkateboardBuilder\Port\GraphicReviews;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One deck line's graphic, review and print file, read from its order's lines: one home for the read the review's
 * services each wrote by hand (the whole service read's W1-10, D-3928). A class of its own, as `GraphicReviews` is a
 * port 1.10.0 shipped (D-1351).
 *
 * @since 1.13.0
 */
final class ReviewLine {

	/**
	 * The line's review.
	 *
	 * @since 1.13.0
	 *
	 * @param GraphicReviews $reviews The orders' reviews.
	 * @param int            $order   The order's ID.
	 * @param int            $item    The deck line's item ID.
	 * @return array{line: GraphicLine, review: Review, print: string}|null Null where the order has no such line.
	 */
	public static function of( GraphicReviews $reviews, int $order, int $item ): ?array {
		return $reviews->lines( $order )[ $item ] ?? null;
	}
}
