<?php
/**
 * A decimal with no trailing zeros.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Measure;

use function rtrim;
use function str_contains;

/**
 * A decimal written as plainly as it reads: `8.2500` as `8.25`, `54.0000` as `54`. `SizeName` and
 * `Service\SentFields` each trimmed it (the 1.14.0 whole read's SRV-34); `Support\LayerPlace` keeps its own, as the
 * support layer reaches nothing of the builder's, and its test holds the two equal (D-4200).
 *
 * @since 1.14.0
 */
final class PlainDecimal {

	/**
	 * The decimal with its trailing zeros, and a point left with nothing after it, taken off. A whole number with no
	 * point keeps its zeros.
	 *
	 * @since 1.14.0
	 *
	 * @param string $decimal A decimal, a point before its fraction.
	 */
	public static function of( string $decimal ): string {
		return str_contains( $decimal, '.' ) ? rtrim( rtrim( $decimal, '0' ), '.' ) : $decimal;
	}
}
