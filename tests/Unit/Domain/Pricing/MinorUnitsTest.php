<?php
/**
 * Money between a decimal amount and whole minor units.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Pricing;

use CreativeBranding\SkateboardBuilder\Domain\Pricing\MinorUnits;
use PHPUnit\Framework\Attributes\DataProvider;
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
			'dinars, three'          => array( '4.125', 3, 4125, '4.125' ),
			'nothing'                => array( '0', 2, 0, '0.00' ),
			'a negative'             => array( '-3.50', 2, -350, '-3.50' ),
			'not a number'           => array( 'free', 2, 0, '0.00' ),
			'decimals below nothing' => array( '7.4', -1, 7, '7' ),
		);
	}

	#[DataProvider( 'amounts' )]
	public function test_an_amount_is_turned_into_minor_units_and_back( string|float $amount, int $decimals, int $minor, string $back ): void {
		self::assertSame( $minor, MinorUnits::from( $amount, $decimals ) );
		self::assertSame( $back, MinorUnits::to( $minor, $decimals ) );
	}
}
