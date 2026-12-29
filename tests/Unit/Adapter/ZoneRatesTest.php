<?php
/**
 * What the shopper's shipping zone offers.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use CreativeBranding\SkateboardBuilder\Adapter\ZoneRates;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): WooShippingZones' rules from the values WooCommerce holds (D-166).
 */
#[CoversClass( ZoneRates::class )]
final class ZoneRatesTest extends TestCase {

	/**
	 * Customers, and whether each holds an address.
	 *
	 * @return array<string, array{bool, bool, int, string, string, string, string}>
	 */
	public static function customers(): array {
		return array(
			'a default country, nothing given' => array( false, false, 0, '', '', '', 'CA' ),
			'shipping worked out'              => array( true, true, 0, '', '', '', 'CA' ),
			'a saved country, signed in'       => array( true, false, 3, 'CA', '', '', 'CA' ),
			'a saved country, a guest'         => array( false, false, 0, 'CA', '', '', 'CA' ),
			'signed in, nothing saved'         => array( false, false, 3, '', '', '', 'CA' ),
			'a postcode'                       => array( true, false, 0, '', 'H2X', '', 'CA' ),
			'a city'                           => array( true, false, 0, '', '', 'Montreal', 'CA' ),
			'worked out, no country'           => array( false, true, 3, 'CA', 'H2X', 'Montreal', '' ),
		);
	}

	#[DataProvider( 'customers' )]
	public function test_an_address_is_held_only_where_the_shopper_gave_one_and_it_has_a_country( bool $held, bool $calculated, int $customer, string $saved, string $postcode, string $city, string $country ): void {
		self::assertSame( $held, ZoneRates::held( compact( 'calculated', 'customer', 'saved', 'postcode', 'city', 'country' ) ) );
	}

	public function test_free_shipping_that_asks_nothing_and_the_least_amount_asked_and_the_lowest_plain_flat_rate(): void {
		$rates = ZoneRates::of(
			'Quebec',
			array(
				array( 'free', 'min_amount', '150' ),
				array( 'free', 'either', 100 ),
				array( 'free', 'coupon', '20' ),
				array( 'free', 'min_amount', '' ),
				array( 'flat', ' 12.50 ', 'none' ),
				array( 'flat', '9', 'taxable' ),
				array( 'flat', '[qty] * 2', 'none' ),
			),
			2,
			false
		);

		self::assertSame( array( 'Quebec', false, 10000, 900, 2 ), array( $rates->place, $rates->free, $rates->freeFrom, $rates->flat, $rates->decimals ) );
	}

	public function test_free_shipping_asking_nothing_is_free_and_a_taxable_flat_rate_is_not_said_where_the_cart_shows_tax(): void {
		$rates = ZoneRates::of(
			'Ontario',
			array(
				array( 'flat', '9', 'taxable' ),
				array( 'free', '', '5' ),
				array( 'flat', '15', 'none' ),
				array( 'free', 'coupon', '1' ),
			),
			0,
			true
		);

		self::assertSame( array( true, null, 15 ), array( $rates->free, $rates->freeFrom, $rates->flat ) );
		self::assertSame( array( false, null, null ), array( ZoneRates::of( 'X', array(), 2, false )->free, ZoneRates::of( 'X', array(), 2, false )->freeFrom, ZoneRates::of( 'X', array(), 2, false )->flat ) );
		self::assertNull( ZoneRates::of( 'X', array( array( 'free', null, '5' ) ), 2, false )->freeFrom, 'a free shipping whose setting is none asks nothing' );
		self::assertTrue( ZoneRates::of( 'X', array( array( 'free', null, '5' ) ), 2, false )->free );
	}

	public function test_the_place_is_the_states_name_where_there_is_one_else_the_countrys(): void {
		$countries = array(
			'CA' => 'Canada',
			'CI' => 'C&ocirc;te d&#039;Ivoire',
			'NO' => 7,
		);

		self::assertSame( 'Québec', ZoneRates::place( 'CA', 'QC', array( 'QC' => 'Qu&eacute;bec' ), $countries ) );
		self::assertSame( 'Canada', ZoneRates::place( 'CA', 'ZZ', array( 'QC' => 'Québec' ), $countries ) );
		self::assertSame( 'Canada', ZoneRates::place( 'CA', '', array( '' => 'Nowhere' ), $countries ) );
		self::assertSame( 'Canada', ZoneRates::place( 'CA', 'QC', false, $countries ) );
		self::assertSame( "Côte d'Ivoire", ZoneRates::place( 'CI', '', array(), $countries ) );
		self::assertSame( '', ZoneRates::place( 'ZZ', '', array(), $countries ) );
		self::assertSame( '7', ZoneRates::place( 'NO', '', array(), $countries ) );
		// The 1.14.0 whole read's SRV-13: a name is plain text as `PlainText` makes it, HTML5's entities and tags too.
		self::assertSame( "Côte d'Ivoire", ZoneRates::place( 'XX', '', array(), array( 'XX' => '<span>C&ocirc;te d&apos;Ivoire</span>' ) ) );
	}

	// The 1.14.0 rotation's ROT-D-6: an amount past what the plugin can add up gave a wrong figure with PHP's warning
	// alone. It is said as no amount, and a rate the plugin can add up still is.
	public function test_an_amount_past_what_the_plugin_can_add_up_is_no_amount(): void {
		$rates = ZoneRates::of(
			'X',
			array(
				array( 'free', 'min_amount', '1e300' ),
				array( 'flat', '92233720368547758', 'none' ),
				array( 'flat', '12', 'none' ),
			),
			2,
			false
		);
		self::assertSame( array( null, 1200 ), array( $rates->freeFrom, $rates->flat ) );
		self::assertSame( array( null, null ), array( ZoneRates::of( 'X', array( array( 'free', 'min_amount', '150' ), array( 'flat', '12', 'none' ) ), 20, false )->freeFrom, ZoneRates::of( 'X', array( array( 'flat', '12', 'none' ) ), 20, false )->flat ), 'more minor units than an integer holds at twenty decimals' );
	}
}
