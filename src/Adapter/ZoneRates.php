<?php
/**
 * What the shopper's shipping zone offers, from its methods' settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\MinorUnits;
use CreativeBranding\SkateboardBuilder\Port\ShippingRates;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\PlainText;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooShippingZones' rules (D-166), from the values WooCommerce's customer, zone and methods hold: whether an address is
 * held, the free shipping and flat rate a shopper is told of, and the place's name. WooShippingZones reads them through
 * WooCommerce, so the rules are unit tested apart from it (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `WooShippingZones::held()`, `::least()`, `::flat()`, `::lowest()`, `::place()` and part
 *              of `::rates()`.
 */
final class ZoneRates {

	/**
	 * Whether the customer holds an address to quote for: a country, and one the shopper gave, not a default. A guest
	 * gives one by working out shipping or typing a postcode or city; a signed-in customer by saving a country.
	 *
	 * @since 1.9.0
	 *
	 * @phpstan-param array{calculated: bool, customer: int, saved: string, postcode: string, city: string, country: string} $customer
	 *
	 * @param array<string, bool|int|string> $customer What WooCommerce's customer holds: whether shipping was worked out, its
	 *                                                 ID, its saved country, postcode and city as entered, and the
	 *                                                 country its shipping goes to.
	 */
	public static function held( array $customer ): bool {
		return '' !== $customer['country']
			&& ( $customer['calculated']
				|| ( $customer['customer'] > 0 && '' !== $customer['saved'] )
				|| '' !== $customer['postcode']
				|| '' !== $customer['city'] );
	}

	/**
	 * The zone's rates: free shipping that asks nothing, the least amount free shipping asks, and the lowest plain flat
	 * rate, each in minor units.
	 *
	 * @since 1.9.0
	 *
	 * @param string                                            $place     The place's name.
	 * @param list<array{0: 'free'|'flat', 1: mixed, 2: mixed}> $methods   The zone's enabled methods: free shipping's
	 *                                                              `requires` and `min_amount`, a flat rate's `cost` and
	 *                                                              `tax_status`.
	 * @param int                                               $decimals  The shop's price decimals.
	 * @param bool                                              $inclusive Whether the cart shows prices with tax.
	 */
	public static function of( string $place, array $methods, int $decimals, bool $inclusive ): ShippingRates {
		$free = false;
		$from = array();
		$flat = array();
		foreach ( $methods as [ $kind, $one, $two ] ) {
			if ( 'free' === $kind ) {
				$asks   = Cast::str( $one );
				$free   = $free || '' === $asks;
				$from[] = self::least( $asks, $two, $decimals );
			} else {
				$flat[] = self::flat( $one, $two, $inclusive, $decimals );
			}
		}
		return new ShippingRates( $place, $free, self::lowest( $from ), self::lowest( $flat ), $decimals );
	}

	/**
	 * The place's name: the state's, where the country has states and one is held, else the country's.
	 *
	 * @since 1.9.0
	 *
	 * @param string               $country   The country's code.
	 * @param string               $state     The state's code, or ''.
	 * @param mixed                $states    The country's states, as WooCommerce gives them.
	 * @param array<string, mixed> $countries The countries' names, by code.
	 */
	public static function place( string $country, string $state, mixed $states, array $countries ): string {
		$name = is_array( $states ) && '' !== $state ? ( $states[ $state ] ?? '' ) : '';
		if ( '' === $name ) {
			$name = $countries[ $country ] ?? '';
		}
		return PlainText::of( Cast::str( $name ) );
	}

	/**
	 * The least amount free shipping asks for, where it asks for one.
	 *
	 * @param string $asks     What it requires.
	 * @param mixed  $amount   Its least amount.
	 * @param int    $decimals The shop's price decimals.
	 */
	private static function least( string $asks, mixed $amount, int $decimals ): ?int {
		if ( ! in_array( $asks, array( 'min_amount', 'either' ), true ) || ! is_numeric( $amount ) ) {
			return null;
		}
		return self::minor( Cast::float( $amount ), $decimals );
	}

	/**
	 * A flat rate's cost as a shopper pays it, where it is a plain amount.
	 *
	 * @param mixed $cost      Its cost.
	 * @param mixed $status    Its tax status.
	 * @param bool  $inclusive Whether the cart shows prices with tax.
	 * @param int   $decimals  The shop's price decimals.
	 */
	private static function flat( mixed $cost, mixed $status, bool $inclusive, int $decimals ): ?int {
		// WooCommerce keeps a cost with a decimal point; anything but a number is a formula. PHP reads a number with
		// spaces around it as a number, so a cost typed with a space needs no trim.
		$cost = Cast::str( $cost );
		return is_numeric( $cost ) && ! ( $inclusive && 'taxable' === $status ) ? self::minor( (float) $cost, $decimals ) : null;
	}

	/**
	 * An amount in minor units, or none where the shop's decimals leave it more than the plugin can add up: the
	 * shipping line then says no amount (the 1.14.0 rotation's ROT-D-6, D-4211).
	 *
	 * @param float $amount   The amount.
	 * @param int   $decimals The shop's price decimals.
	 */
	private static function minor( float $amount, int $decimals ): ?int {
		try {
			return MinorUnits::from( $amount, $decimals );
		} catch ( InvalidMoney ) {
			return null;
		}
	}

	/**
	 * The lowest amount said, or null where none is.
	 *
	 * @param list<int|null> $amounts The amounts.
	 */
	private static function lowest( array $amounts ): ?int {
		$said = array_filter( $amounts, static fn ( ?int $amount ): bool => null !== $amount );
		return array() === $said ? null : min( $said );
	}
}
