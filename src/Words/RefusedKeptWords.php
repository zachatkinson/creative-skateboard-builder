<?php
/**
 * How long the shop keeps a refused graphic, for the order's staff box.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A refused graphic is deleted the shop's unordered days after the refusal (D-2496). The staff box says when, while the
 * graphic is kept, and once it is gone says why, by the same sentence, so an order whose line still names a graphic
 * never shows it gone with no reason (#409, D-4096). `Order\GraphicReviewView` decides when it is said.
 *
 * @since 1.14.0
 */
final class RefusedKeptWords {

	/**
	 * The sentence.
	 *
	 * @since 1.14.0
	 *
	 * @param int    $days  The shop's unordered days.
	 * @param string $until The day it is deleted, as the shop writes a date.
	 */
	public static function of( int $days, string $until ): string {
		/* translators: 1: how many days the shop keeps a refused graphic. 2: the date it is deleted, in the site's date format. */
		return sprintf( _n( 'The shop keeps a refused graphic %1$s day after its refusal, until %2$s, then deletes it.', 'The shop keeps a refused graphic %1$s days after its refusal, until %2$s, then deletes it.', $days, 'creative-skateboard-builder' ), PlainNumber::of( $days ), $until );
	}
}
