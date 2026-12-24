<?php
/**
 * Money between a decimal amount and whole minor units.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Pricing;

use function is_numeric;
use function max;
use function number_format;
use function round;

/**
 * Turns a decimal amount, as the shop holds a price, into whole minor units, as the plugin works with money, and
 * back: the one place the currency's decimals are applied (the 1.6.0 audit's S4-13, D-1211). A currency of no
 * decimals, such as the yen, works as one of two or three.
 *
 * @since 1.7.0
 */
final class MinorUnits {

	/**
	 * An amount in whole minor units, rounded half away from zero; anything not numeric is none. The amount is
	 * rounded at the currency's decimals first, as `round()` and the `number_format()` the shop shows it with do,
	 * so the float product cannot take half a minor unit down (1.005 is 101 cents, not 100; TDOM-A1).
	 *
	 * @since 1.7.0
	 *
	 * @param string|float $amount   The amount, such as "59.95".
	 * @param int          $decimals The currency's decimals.
	 */
	public static function from( string|float $amount, int $decimals ): int {
		if ( ! is_numeric( $amount ) ) {
			return 0;
		}
		$decimals = max( 0, $decimals );
		return (int) round( round( (float) $amount, $decimals ) * 10 ** $decimals );
	}

	/**
	 * Whole minor units as a decimal amount with the currency's decimals and a point, such as "59.95", as the shop
	 * stores a price.
	 *
	 * @since 1.7.0
	 *
	 * @param int $minor    The amount, in whole minor units.
	 * @param int $decimals The currency's decimals.
	 */
	public static function to( int $minor, int $decimals ): string {
		$decimals = max( 0, $decimals );
		return number_format( $minor / 10 ** $decimals, $decimals, '.', '' );
	}
}
