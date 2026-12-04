<?php
/**
 * WooCommerce's shipping zones, for the shopper's address.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\ShippingRates;
use CreativeBranding\SkateboardBuilder\Port\ShippingZones;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use WC_Customer;
use WC_Shipping_Flat_Rate;
use WC_Shipping_Free_Shipping;
use WC_Shipping_Zones;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\MinorUnits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the zone that matches the address WooCommerce holds for the shopper (D-166).
 *
 * - **An address held,** not a default: a signed-in customer's saved shipping country, or a guest's who has worked
 *   out shipping in the cart (`has_calculated_shipping()`). A guest with no session is not given one: no session, no
 *   customer, no geolocation for a line the shopper did not ask for.
 * - **Free shipping** that asks nothing, or a least amount (`min_amount`, alone or "either"). One that asks for a
 *   coupon is not said: the builder cannot know of one.
 * - **A flat rate** whose cost is a plain amount, as a shopper pays it: where prices are shown with tax and the rate
 *   is taxable, the amount set is not what is paid, so it is not said. A cost worked out from a formula is not said.
 *
 * @since 0.6.0
 */
final class WooShippingZones implements ShippingZones {

	/**
	 * The rates of the shopper's zone, or null where no address is held.
	 *
	 * @since 0.6.0
	 */
	public function rates(): ?ShippingRates {
		$customer = self::customer();
		if ( null === $customer ) {
			return null;
		}
		$country = $customer->get_shipping_country();
		if ( ! self::held( $customer ) || '' === $country ) {
			return null;
		}
		$state    = $customer->get_shipping_state();
		$zone     = WC_Shipping_Zones::get_zone_matching_package(
			array(
				'destination' => array(
					'country'   => $country,
					'state'     => $state,
					'postcode'  => $customer->get_shipping_postcode(),
					'city'      => $customer->get_shipping_city(),
					'address'   => '',
					'address_2' => '',
				),
			)
		);
		$decimals = wc_get_price_decimals();
		$free     = false;
		$from     = array();
		$flat     = array();
		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( $method instanceof WC_Shipping_Free_Shipping ) {
				$asks   = Cast::str( $method->get_option( 'requires' ) );
				$free   = $free || '' === $asks;
				$from[] = self::least( $method, $asks, $decimals );
			} elseif ( $method instanceof WC_Shipping_Flat_Rate ) {
				$flat[] = self::flat( $method, $decimals );
			}
		}
		return new ShippingRates( self::place( $country, $state ), $free, self::lowest( $from ), self::lowest( $flat ), $decimals );
	}

	/**
	 * Whether the customer holds an address: worked out by a classic cart's calculator or checkout; saved to an
	 * account; or typed through the Store API (the Cart block's calculator, the Checkout block, the Mini-Cart), which
	 * marks nothing as worked out but gives a postcode or a city, where WooCommerce's default fills the country and
	 * state alone (WooCommerce 11.3.0, includes/data-stores/class-wc-customer-data-store-session.php:164; Cowork's
	 * review, should-fix 6).
	 *
	 * @param WC_Customer $customer The shopper's customer.
	 */
	private static function held( WC_Customer $customer ): bool {
		return $customer->has_calculated_shipping()
			|| ( $customer->get_id() > 0 && '' !== $customer->get_shipping_country( 'edit' ) )
			|| '' !== $customer->get_shipping_postcode( 'edit' )
			|| '' !== $customer->get_shipping_city( 'edit' );
	}

	/**
	 * The least amount a free shipping method asks for, in minor units, or null where it asks for none.
	 *
	 * @param WC_Shipping_Free_Shipping $method   The method.
	 * @param string                    $asks     What it requires.
	 * @param int                       $decimals The shop's price decimals.
	 */
	private static function least( WC_Shipping_Free_Shipping $method, string $asks, int $decimals ): ?int {
		$amount = $method->get_option( 'min_amount' );
		if ( ! in_array( $asks, array( 'min_amount', 'either' ), true ) || ! is_numeric( $amount ) ) {
			return null;
		}
		return MinorUnits::from( Cast::float( $amount ), $decimals );
	}

	/**
	 * A flat rate's cost in minor units, as a shopper pays it, or null where it cannot be said: a formula, or an
	 * amount tax is added to before it is shown.
	 *
	 * @param WC_Shipping_Flat_Rate $method   The method.
	 * @param int                   $decimals The shop's price decimals.
	 */
	private static function flat( WC_Shipping_Flat_Rate $method, int $decimals ): ?int {
		// WooCommerce keeps a cost with a decimal point; anything but a number is a formula.
		$cost  = trim( Cast::str( $method->get_option( 'cost' ) ) );
		$taxed = 'taxable' === $method->get_option( 'tax_status' ) && 'incl' === get_option( 'woocommerce_tax_display_cart' ) && wc_tax_enabled();
		return is_numeric( $cost ) && ! $taxed ? MinorUnits::from( (float) $cost, $decimals ) : null;
	}

	/**
	 * The lowest of the amounts said, or null where none was.
	 *
	 * @param list<int|null> $amounts The amounts, null where one could not be said.
	 */
	private static function lowest( array $amounts ): ?int {
		$said = array_filter( $amounts, static fn ( ?int $amount ): bool => null !== $amount );
		return array() === $said ? null : min( $said );
	}

	/**
	 * The shopper's customer: the request's, or the session's where the shopper is signed in or has a session.
	 */
	private static function customer(): ?WC_Customer {
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, asked as its session handler asks it.
		$cookie = Cast::str( apply_filters( 'woocommerce_cookie', 'wp_woocommerce_session_' . COOKIEHASH ) );
		// Only whether the shopper has a session: WooCommerce reads and checks the cookie itself.
		return Shopper::ensure( is_user_logged_in() || isset( $_COOKIE[ $cookie ] ) ); // phpcs:ignore WordPressVIPMinimum.Variables.RestrictedVariables.cache_constraints___COOKIE -- the state route is never cached (D-148).
	}

	/**
	 * The province or state the shop names, else the country.
	 *
	 * @param string $country The country's code.
	 * @param string $state   The state's code, if any.
	 */
	private static function place( string $country, string $state ): string {
		$states = WC()->countries->get_states( $country );
		$name   = is_array( $states ) && '' !== $state ? ( $states[ $state ] ?? '' ) : '';
		if ( '' === $name ) {
			$name = WC()->countries->get_countries()[ $country ] ?? '';
		}
		return html_entity_decode( (string) $name, ENT_QUOTES, 'UTF-8' );
	}
}
