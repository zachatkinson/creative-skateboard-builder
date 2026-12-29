<?php
/**
 * Money between a decimal amount and whole minor units.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Pricing;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidMoney;
use CreativeBranding\SkateboardBuilder\Domain\Kit\MoneyError;
use CreativeBranding\SkateboardBuilder\Domain\Pricing\MinorUnits;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Spec (Rules, Strings): prices are the server's, held in whole minor units. One place turns a decimal amount into
 * them and back, for a currency of none, two or three decimals (the 1.6.0 audit's S4-13, D-1211).
 */
final class MinorUnitsTest extends TestCase {

	/**
	 * An amount, the currency's decimals, its minor units, and those written back.
	 *
	 * @return array<string, array{0: string|float, 1: int, 2: int, 3: string}>
	 */
	public static function amounts(): array {
		return array(
			'yen, none'              => array( '1500', 0, 1500, '1500' ),
			'yen, rounded'           => array( '1500.6', 0, 1501, '1501' ),
			'dollars, two'           => array( '59.95', 2, 5995, '59.95' ),
			'dollars, a float'       => array( 59.95, 2, 5995, '59.95' ),
			'dollars, half a cent'   => array( '10.005', 2, 1001, '10.01' ),
			'dollars, whole'         => array( '12', 2, 1200, '12.00' ),
			'dollars, a hair over'   => array( '1.10', 2, 110, '1.10' ),
			'dinars, three'          => array( '4.125', 3, 4125, '4.125' ),
			'nothing'                => array( '0', 2, 0, '0.00' ),
			'a negative'             => array( '-3.50', 2, -350, '-3.50' ),
			'not a number'           => array( 'free', 2, 0, '0.00' ),
			'a number, then words'   => array( '12 dollars', 2, 0, '0.00' ),
			'decimals below nothing' => array( '7.4', -1, 7, '7' ),
		);
	}

	#[DataProvider( 'amounts' )]
	public function test_an_amount_is_turned_into_minor_units_and_back( string|float $amount, int $decimals, int $minor, string $back ): void {
		self::assertSame( $minor, MinorUnits::from( $amount, $decimals ) );
		self::assertSame( $back, MinorUnits::to( $minor, $decimals ) );
	}

	/**
	 * Half a minor unit goes up, away from zero, at every amount below a thousand at two and three decimals, as
	 * `round()` and the `number_format()` that `wc_price()` shows a price with take it; the float product alone took
	 * 1.005 to 100 (the 1.14.0 audit's TDOM-A1). It covers amounts written as strings and as floats, both signs; it
	 * does not cover amounts of a thousand or more, nor currencies of four decimals. The sweep is in the group
	 * `invariant`, which the domain's path coverage and Infection leave out, as D-059 has it; the next test pins 1.005.
	 */
	#[Group( 'invariant' )]
	public function test_half_a_minor_unit_rounds_away_from_zero_at_every_amount(): void {
		$low = array();
		foreach ( array( 2, 3 ) as $decimals ) {
			$scale = 10 ** $decimals;
			for ( $units = 0; $units < 1000 * $scale; ++$units ) {
				$amount = sprintf( '%d.%0' . $decimals . 'd5', intdiv( $units, $scale ), $units % $scale );
				$minor  = MinorUnits::from( $amount, $decimals );
				if ( $units + 1 !== $minor || number_format( (float) $amount, $decimals, '.', '' ) !== MinorUnits::to( $minor, $decimals ) ) {
					$low[] = $amount;
				}
			}
		}
		self::assertSame( array(), array_slice( $low, 0, 5 ), count( $low ) . ' amounts rounded wrong.' );
	}

	/**
	 * 1.005 is 101 cents, written as a string or a float, either sign, where the float product alone took it to 100
	 * (TDOM-A1).
	 */
	public function test_one_and_half_a_cent_is_a_hundred_and_one_cents(): void {
		self::assertSame( 101, MinorUnits::from( '1.005', 2 ) );
		self::assertSame( 101, MinorUnits::from( 1.005, 2 ) );
		self::assertSame( -101, MinorUnits::from( '-1.005', 2 ) );
	}

	// The 1.14.0 rotation's ROT-D-6: 20 decimals gave -191823955604013056, 1e300 gave 0 and 92233720368547758 at
	// two decimals PHP_INT_MIN, each with PHP's warning alone. Each is refused with the code that names decimals, as
	// MoneyError takes no new case (D-4201).
	public function test_more_minor_units_than_an_integer_holds_are_refused(): void {
		$refused = array(
			array( '59.95', 20 ),
			array( '1e300', 2 ),
			array( '-1e300', 2 ),
			array( '92233720368547758', 2 ),
			array( '-92233720368547758.08', 2 ),
			array( 1e19, 0 ),
			array( '1e400', 2 ),
			array( '-1e400', 0 ),
		);
		foreach ( $refused as [ $amount, $decimals ] ) {
			try {
				MinorUnits::from( $amount, $decimals );
				self::fail( $amount . ' at ' . $decimals . ' decimals is refused' );
			} catch ( InvalidMoney $money ) {
				self::assertSame( MoneyError::TooManyDecimals->value, $money->getMessage() );
			}
		}
	}

	// D-4228: nine decimals are a price the shop can still say; the build's fee is refused at them, not its parts.
	public function test_any_decimals_and_the_most_an_integer_holds_near_its_end_are_kept(): void {
		self::assertSame( 5995000000, MinorUnits::from( '59.95', 8 ) );
		self::assertSame( 59950000000, MinorUnits::from( '59.95', 9 ) );
		self::assertSame( 100000000000000, MinorUnits::from( '1000000000000', 2 ) );
		self::assertSame( -100000000000000, MinorUnits::from( '-1000000000000', 2 ) );
		self::assertGreaterThan( 9223372036000000000, MinorUnits::from( '92233720368', 8 ), 'just under the most an integer holds' );
		self::assertLessThan( -9223372036000000000, MinorUnits::from( '-92233720368', 8 ) );
		self::assertSame( 0, MinorUnits::from( 'nan', 2 ), 'not numeric, so none' );
	}
}
