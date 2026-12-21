<?php
/**
 * A value read back from where it was stored.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A stored value read back as a count or as text, one way, in place of a narrowing written in each state's class (the
 * whole service read's W2-10, D-3928). In Service, as Service may not read `Support\Cast`; a class of its own, as the
 * states are earlier releases' (D-1351).
 *
 * @since 1.13.0
 */
final class StoredValue {

	/**
	 * A count as kept, or 0 where it is not a whole number of 0 or more.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $value What was stored.
	 * @return int<0, max>
	 */
	public static function count( mixed $value ): int {
		return is_int( $value ) ? max( 0, $value ) : 0;
	}

	/**
	 * Text as kept, or empty where it is not text.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $value What was stored.
	 */
	public static function text( mixed $value ): string {
		return is_string( $value ) ? $value : '';
	}
}
