<?php
/**
 * A deck line's review, as stored on the line.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WC_Order_Item;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a deck line keeps of its graphic's review, read from the line's meta in one place, for `Review::read()` to
 * judge: the line's box, the refusal's email and the reviews' adapter each read the key themselves (the 1.11.0
 * audit's ALL-F-5, D-3417). Support reads no domain class, so the judging stays with each caller's `Review::read()`.
 *
 * @since 1.11.0
 */
final class ReviewMeta {

	/**
	 * The review as the line keeps it, unread.
	 *
	 * @since 1.11.0
	 *
	 * @param WC_Order_Item $item The deck's line.
	 */
	public static function of( WC_Order_Item $item ): mixed {
		return $item->get_meta( GraphicLineKeys::REVIEW, true );
	}
}
