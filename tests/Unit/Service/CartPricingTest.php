<?php
/**
 * What the cart charges for a build's lines.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use CreativeBranding\SkateboardBuilder\Service\Build;
use CreativeBranding\SkateboardBuilder\Service\CartPricing;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Shop;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeMoney;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryKits;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\InMemoryShopSettings;
use PHPUnit\Framework\TestCase;

/**
 * Spec (Cart, checkout and orders): the kit's line costs its assembly fee, each part its price less the build
 * discount, taken once, and a coupon reaches a part through its kit (the 1.6.0 audit's S2-23, D-1212).
 */
final class CartPricingTest extends TestCase {

	private const KIT = 77;

	private const PICKS = Shop::COMPLETE;

	private const QUANTITIES = BuildCartTest::QUANTITIES;

	private InMemoryKits $kits;

	private InMemoryShopSettings $settings;

	private CartPricing $pricing;

	private FakeMoney $money;

	protected function setUp(): void {
		$this->kits     = new InMemoryKits();
		$this->settings = new InMemoryShopSettings();
		$this->money    = new FakeMoney();
		$this->pricing  = new CartPricing( $this->kits, $this->settings, $this->money );
		$this->kits->add( self::KIT, Shop::kit(), Shop::parts() );
	}

	public function test_the_kits_line_costs_the_assembly_fee_and_nothing_without_assembly(): void {
		$fee = Shop::kit()->assembly->fee( 2 );
		self::assertGreaterThan( 0, $fee, 'the fixture kit charges for assembly' );
		$with    = new Build( 'a', self::KIT, self::PICKS, self::QUANTITIES, true );
		$without = new Build( 'b', self::KIT, self::PICKS, self::QUANTITIES, false );
		self::assertSame( $fee, $this->pricing->fee( $with ) );
		self::assertSame( 0, $this->pricing->fee( $without ) );
		self::assertSame( 0, $this->pricing->fee( new Build( 'c', 9, self::PICKS, self::QUANTITIES, true ) ), 'a kit that no longer reads' );

		$this->money->decimals = 0;
		self::assertSame( Shop::kit()->assembly->fee( 0 ), $this->pricing->fee( $with ), "in the shop's own minor units" );
		$this->money->decimals = 9;
		self::assertSame( 0, $this->pricing->fee( $with ), 'a fee with no such minor unit' );
	}

	public function test_a_part_is_charged_the_shops_price_less_the_build_discount(): void {
		self::assertSame( 7000, $this->pricing->charged( 7000 ), 'no discount unless the shop sets one' );
		$this->settings->terms = BuildTerms::read( array( BuildTerms::DISCOUNT => '7.5' ) );
		self::assertSame( 6475, $this->pricing->charged( 7000 ) );
		self::assertSame( 924, $this->pricing->charged( 999 ), '924.075, to the minor unit' );
		self::assertSame( 19, $this->pricing->charged( 20 ), '18.5, half up' );
	}

	// The auditor's finding 1 on milestone 5: this arithmetic was in the hook, where no unit test or mutant reached it.
	public function test_a_lines_price_is_the_shops_less_the_discount_taken_once_however_often_it_is_asked(): void {
		self::assertSame( array( '70', null ), $this->pricing->repriced( '70', null, 2 ), 'no discount: the price asked, and nothing to give' );
		self::assertSame( array( '80', null ), $this->pricing->repriced( '70', array( '80', '70' ), 2 ), 'a discount the shop has taken away: the price asked comes back' );

		$this->settings->terms = BuildTerms::read( array( BuildTerms::DISCOUNT => '10' ) );
		self::assertSame( array( '70', '63.00' ), $this->pricing->repriced( '70', null, 2 ) );
		self::assertSame( array( '70', '63.00' ), $this->pricing->repriced( '63.00', array( '70', '63.00' ), 2 ), 'asked again: the discount comes off the price asked, not off what was given' );
		self::assertSame( array( '63.00', '56.70' ), $this->pricing->repriced( '63.00', null, 2 ), 'a price nobody gave is the shop\'s own' );
		self::assertSame( array( '75', '67.50' ), $this->pricing->repriced( '75', array( '70', '63.00' ), 2 ), 'the shop\'s price moved since: the new one is the one asked' );
		self::assertSame( array( '9.99', '8.99' ), $this->pricing->repriced( '9.99', null, 2 ), '8.991, to the minor unit' );
		self::assertSame( array( '0.15', '0.14' ), $this->pricing->repriced( '0.15', null, 2 ), '13.5, half up' );
		self::assertSame( array( '1234.5', '1111.050' ), $this->pricing->repriced( '1234.5', null, 3 ), 'in the currency\'s own decimals, with no thousands mark' );
		self::assertSame( array( '700', '630' ), $this->pricing->repriced( '700', null, 0 ) );
		self::assertSame( array( '0', null ), $this->pricing->repriced( '0', null, 2 ), 'nothing off nothing' );
		self::assertSame( array( '19.999', '18.00' ), $this->pricing->repriced( '19.999', null, 2 ), 'a price finer than the currency is rounded before the discount' );
		self::assertSame( array( '19.991', '17.99' ), $this->pricing->repriced( '19.991', null, 2 ), 'to the nearest, down as well as up' );
		self::assertSame( array( '', null ), $this->pricing->repriced( '', null, 2 ), 'a product with no price is given none' );
	}

	public function test_a_coupon_reaches_a_part_through_its_kit_and_a_fixed_one_where_the_setting_says(): void {
		// Not a fixed product coupon: fixed, part, kit, the kit left out, the part itself left out. Left out is
		// WooCommerce's answer with the coupon's lists of what it takes cleared (D-1165), so a part the coupon does
		// not name but does not leave out either is taken through its kit.
		self::assertTrue( $this->pricing->couponTakes( false, true, false, false, false ), 'one for the part itself' );
		self::assertTrue( $this->pricing->couponTakes( false, false, true, false, false ), 'one for the kit, which leaves out nothing of the part' );
		self::assertFalse( $this->pricing->couponTakes( false, false, false, false, false ) );
		self::assertFalse( $this->pricing->couponTakes( false, true, true, true, false ), 'the kit left out takes its parts with it' );
		self::assertFalse( $this->pricing->couponTakes( false, false, true, false, true ), 'a part the coupon leaves out is left out, though the coupon takes its kit' );

		self::assertFalse( $this->pricing->couponTakes( true, true, true, false, false ), 'a fixed product coupon stays on the kit\'s line' );
		$this->settings->terms = BuildTerms::read( array( BuildTerms::COUPONS => BuildTerms::ON_PARTS ) );
		self::assertTrue( $this->pricing->couponTakes( true, false, true, false, false ), 'unless the shop sends it to the parts' );
		self::assertTrue( $this->pricing->couponTakes( true, true, false, false, false ) );
		self::assertFalse( $this->pricing->couponTakes( true, false, false, false, false ) );
		self::assertFalse( $this->pricing->couponTakes( true, true, true, true, false ) );
		self::assertFalse( $this->pricing->couponTakes( true, false, true, false, true ), 'and so is one a fixed product coupon leaves out' );
		$this->settings->terms = BuildTerms::read( array( BuildTerms::COUPONS => BuildTerms::ON_KIT ) );
		self::assertFalse( $this->pricing->couponTakes( true, true, true, false, false ) );
	}

	// The 1.14.0 rotation's ROT-D-6: decimals or a price past what the plugin can add up threw out of the cart's
	// totals once MinorUnits refused them. The line keeps the shop's price, as WooCommerce has it.
	public function test_a_price_past_what_the_plugin_can_add_up_keeps_the_shops_price(): void {
		$this->settings->terms = BuildTerms::read( array( BuildTerms::DISCOUNT => '10' ) );
		self::assertSame( array( '70', null ), $this->pricing->repriced( '70', null, 20 ) );
		self::assertSame( array( '1e300', null ), $this->pricing->repriced( '1e300', null, 2 ) );
		self::assertSame( array( '70', '63.00' ), $this->pricing->repriced( '70', null, 2 ), 'one it can add up is discounted' );
	}
}
