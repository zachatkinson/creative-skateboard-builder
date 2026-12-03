<?php
/**
 * A product's or a post's ID, read from what was sent.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A product's or a post's ID, read one way wherever one is sent (the 1.6.0 audit's S2-14). Not on `Cast`, which a
 * request that began on 1.6.0 can hold without it (D-1351).
 *
 * @since 1.7.0
 */
final class PositiveId {

	/**
	 * A product's or a post's ID: a positive whole number, or a string of its digits with no leading zero, no sign and
	 * nothing after it (`\z`, not `$`, which allows a trailing newline); anything else is 0 (S2-14). Up to 18 digits,
	 * so the number always fits.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $value Value.
	 * @return int The ID, or 0.
	 */
	public static function of( mixed $value ): int {
		if ( is_int( $value ) ) {
			return max( 0, $value );
		}
		return is_string( $value ) && 1 === preg_match( '/\A[1-9][0-9]{0,17}\z/', $value ) ? (int) $value : 0;
	}
}
