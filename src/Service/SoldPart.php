<?php
/**
 * The part a sold pick names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The part a pick in an order's snapshot names: a whole number from 1, as stored, and nothing else. One reading, which
 * the workshop's and Order again's ask (the whole service read's W2-13, D-3928). A class of its own, as the snapshot's
 * readers are earlier releases' (D-1351).
 *
 * @since 1.13.0
 */
final class SoldPart {

	/**
	 * The pick's part.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $pick The pick as stored.
	 * @return int|null Null where it names no part.
	 */
	public static function of( mixed $pick ): ?int {
		$part = is_array( $pick ) ? ( $pick['part'] ?? null ) : null;
		return is_int( $part ) && $part >= 1 ? $part : null;
	}
}
