<?php
/**
 * Money between a decimal amount and whole minor units.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Pricing;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Kit\MoneyError;

use function abs;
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
	 * The most decimals a currency may have, as the assembly fee's (`Kit\Assembly::fee()`).
	 */
	private const int MOST_DECIMALS = 8;

	/**
	 * The least whole number of minor units an integer does not hold: 2 to the 63rd, as a float holds it exactly.
	 */
	private const float PAST_MOST = 9223372036854775808.0;

	/**
	 * An amount in whole minor units, rounded half away from zero; anything not numeric is none. The amount is
	 * rounded at the currency's decimals first, as `round()` and the `number_format()` the shop shows it with do,
	 * so the float product cannot take half a minor unit down (1.005 is 101 cents, not 100; TDOM-A1). From 1.14.0 a
	 * currency of more than eight decimals, as the assembly fee refuses one, and an amount of more minor units than an
	 * integer holds are refused, where they gave a wrong amount with only PHP's warning (the 1.14.0 rotation's
	 * ROT-D-6, D-4211).
	 *
	 * @since 1.7.0
	 *
	 * @param string|float $amount   The amount, such as "59.95".
	 * @param int          $decimals The currency's decimals.
	 *
	 * @throws InvalidMoney When the decimals are more than eight, or the amount is more minor units than the plugin can
	 *                      add up.
	 */
	public static function from( string|float $amount, int $decimals ): int {
		if ( ! is_numeric( $amount ) ) {
			return 0;
		}
		if ( $decimals > self::MOST_DECIMALS ) {
			$refused = InvalidMoney::because( MoneyError::TooManyDecimals );
			throw $refused;
		}
		$decimals = max( 0, $decimals );
		$minor    = round( round( (float) $amount, $decimals ) * 10 ** $decimals );
		// A number PHP reads past a float's range, such as 1e400, is infinite, and so past it too.
		if ( abs( $minor ) >= self::PAST_MOST ) {
			$refused = InvalidMoney::because( MoneyError::TooManyDecimals );
			throw $refused;
		}
		return (int) $minor;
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
