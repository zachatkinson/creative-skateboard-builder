<?php
/**
 * A product's or a post's ID, as a request sends it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

use function is_int;
use function is_string;
use function max;
use function preg_match;

/**
 * The one rule an ID is read by wherever one is sent (the 1.6.0 audit's S2-14, D-1109): the adapters, the admin, the
 * front, the services and the Catalogue check all ask it here, the one layer each may reach (the 1.7.0 release audit's
 * COH-10).
 *
 * @since 1.7.0
 */
final class PostId {

	/**
	 * A product's or a post's ID: a positive whole number, or a string of its digits with no leading zero, no sign and
	 * nothing after it (`\z`, not `$`, which allows a trailing newline); anything else is 0. Up to 18 digits, so the
	 * number always fits.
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
