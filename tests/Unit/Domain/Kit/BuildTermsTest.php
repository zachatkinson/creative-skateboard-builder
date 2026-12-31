<?php
/**
 * BuildTerms.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Kit;

use CreativeBranding\SkateboardBuilder\Domain\Kit\BuildTerms;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The shop-wide terms a build is sold on, from the settings (spec: Admin, Settings).
 */
final class BuildTermsTest extends TestCase {

	private const array NO_ASSEMBLY = array(
		'schema_version' => 1,
		'default_on'     => false,
		'fee'            => '0',
		'lead_time'      => '',
		'returns_notice' => '',
	);

	/**
	 * @return iterable<string, array{mixed}>
	 */
	public static function nothing(): iterable {
		yield 'no settings' => array( null );
		yield 'not an array' => array( 'settings' );
		yield 'an empty array' => array( array() );
		yield 'every key wrong' => array(
			array(
				'build_discount'       => 5,
				'fixed_coupons'        => 'cart',
				'rate_limit'           => '120',
				'trusted_proxy_header' => 'X Forwarded For',
				'kit_defaults'         => 'none',
			),
		);
		yield 'defaults with no assembly' => array( array( 'kit_defaults' => array() ) );
		yield 'an assembly the domain does not read' => array( array( 'kit_defaults' => array( 'assembly' => array( 'schema_version' => 1 ) ) ) );
	}

	#[DataProvider( 'nothing' )]
	public function test_settings_that_hold_nothing_read_as_the_defaults( mixed $stored ): void {
		$terms = BuildTerms::read( $stored );
		self::assertSame( 0, $terms->discount );
		self::assertSame( 'kit', $terms->fixedCoupons );
		self::assertSame( self::NO_ASSEMBLY, $terms->assembly );
		self::assertSame( 'best_selling', $terms->recommendedOrder, 'best-selling first, as before 1.5.0' );
		self::assertSame(
			array(
				'build_discount'    => '0',
				'fixed_coupons'     => 'kit',
				'kit_defaults'      => array( 'assembly' => self::NO_ASSEMBLY ),
				'recommended_order' => 'best_selling',
			),
			$terms->toArray()
		);
	}

	public function test_what_the_settings_hold_is_read_and_written_back_the_same(): void {
		$stored = array(
			'build_discount'    => '7.5',
			'fixed_coupons'     => 'parts',
			'kit_defaults'      => array(
				'assembly' => array(
					'schema_version' => 1,
					'default_on'     => true,
					'fee'            => '15.5',
					'lead_time'      => 'Two working days',
					'returns_notice' => 'An assembled board cannot be returned.',
				),
			),
			'recommended_order' => 'menu_order',
		);
		$route  = array(
			'rate_limit'           => 60,
			'trusted_proxy_header' => 'CF-Connecting-IP',
		);
		$terms  = BuildTerms::read( $stored + $route + array( 'attribute_mapping' => array() ) );
		self::assertSame( 750, $terms->discount );
		self::assertSame( 'parts', $terms->fixedCoupons );
		self::assertSame( 'menu_order', $terms->recommendedOrder );
		self::assertSame( $stored['kit_defaults']['assembly'], $terms->assembly );
		self::assertSame( $stored, $terms->toArray(), 'the route\'s two settings are `Service\RouteTerms`\' alone from 1.15.0 (D-4120, D-4240)' );
	}

	public function test_one_wrong_key_leaves_the_others_as_they_are(): void {
		$terms = BuildTerms::read(
			array(
				'build_discount' => '100',
				'fixed_coupons'  => 'parts',
			)
		);
		self::assertSame( 0, $terms->discount );
		self::assertSame( 'parts', $terms->fixedCoupons );
	}

	/**
	 * @return iterable<string, array{mixed, ?int, string}>
	 */
	public static function discounts(): iterable {
		yield 'none' => array( '0', 0, '0' );
		yield 'whole' => array( '5', 500, '5' );
		yield 'one place' => array( '7.5', 750, '7.5' );
		yield 'two places' => array( '12.25', 1225, '12.25' );
		yield 'a small second place' => array( '0.05', 5, '0.05' );
		yield 'zeros it does not need' => array( '10.50', 1050, '10.5' );
		yield 'a zero whole written twice' => array( '07.00', 700, '7' );
		yield 'the most' => array( '99.99', 9999, '99.99' );
		yield 'all of it' => array( '100', null, '' );
		yield 'three places' => array( '5.125', null, '' );
		yield 'a comma' => array( '7,5', null, '' );
		yield 'a sign' => array( '-5', null, '' );
		yield 'no whole' => array( '.5', null, '' );
		yield 'no places' => array( '5.', null, '' );
		yield 'a line after' => array( "5\n", null, '' );
		yield 'words before' => array( 'about 5', null, '' );
		yield 'empty' => array( '', null, '' );
		yield 'a number' => array( 5, null, '' );
		yield 'a float' => array( 7.5, null, '' );
	}

	#[DataProvider( 'discounts' )]
	public function test_a_discount_is_a_percentage_below_100_kept_in_basis_points( mixed $value, ?int $points, string $written ): void {
		self::assertSame( $points, BuildTerms::discountFrom( $value ) );
		if ( null !== $points ) {
			self::assertSame( $written, BuildTerms::read( array( 'build_discount' => $value ) )->toArray()['build_discount'] );
		}
	}

	// The options audit's B1 (D-661): the Recommended order, best-selling first as before, or the shop's own order.
	public function test_the_recommended_order_is_best_selling_first_or_the_shops_own(): void {
		self::assertSame( array( 'best_selling', 'menu_order' ), array_column( \CreativeBranding\SkateboardBuilder\Domain\Kit\RecommendedOrder::cases(), 'value' ), 'best-selling first, the default' );
		self::assertSame( 'best_selling', BuildTerms::orderFrom( 'best_selling' ) );
		self::assertSame( 'menu_order', BuildTerms::orderFrom( 'menu_order' ) );
		foreach ( array( 'Menu_order', 'menu', '', null, true, 1, array( 'menu_order' ) ) as $other ) {
			self::assertNull( BuildTerms::orderFrom( $other ), var_export( $other, true ) );
			self::assertSame( 'best_selling', BuildTerms::read( array( 'recommended_order' => $other ) )->recommendedOrder );
		}
	}

	public function test_a_fixed_product_coupon_lands_on_the_kit_or_on_the_parts(): void {
		self::assertSame( 'kit', BuildTerms::couponsFrom( 'kit' ) );
		self::assertSame( 'parts', BuildTerms::couponsFrom( 'parts' ) );
		self::assertNull( BuildTerms::couponsFrom( 'Kit' ) );
		self::assertNull( BuildTerms::couponsFrom( '' ) );
		self::assertNull( BuildTerms::couponsFrom( null ) );
		self::assertNull( BuildTerms::couponsFrom( true ) );
	}

	/**
	 * @return iterable<string, array{string, string}>
	 */
	public static function fees(): iterable {
		yield 'none' => array( '0', '0' );
		yield 'whole' => array( '15', '15' );
		yield 'cents' => array( '15.50', '15.5' );
		yield 'a small cent' => array( '15.05', '15.05' );
		yield 'four places' => array( '0.0001', '0.0001' );
		yield 'zeros in the middle' => array( '20.0100', '20.01' );
		yield 'the most' => array( '999999999.9999', '999999999.9999' );
	}

	#[DataProvider( 'fees' )]
	public function test_a_new_kits_assembly_is_an_assembly_document_with_its_fee_written_plainly( string $fee, string $written ): void {
		$document = array(
			'schema_version' => 1,
			'default_on'     => true,
			'fee'            => $fee,
			'lead_time'      => 'Two working days',
			'returns_notice' => '',
			'another'        => 'field',
		);
		self::assertSame(
			array(
				'schema_version' => 1,
				'default_on'     => true,
				'fee'            => $written,
				'lead_time'      => 'Two working days',
				'returns_notice' => '',
			),
			self::assembly( $document )
		);
	}

	public function test_an_assembly_the_domain_refuses_is_no_default(): void {
		$on = array(
			'default_on' => true,
			'fee'        => '15',
		) + self::NO_ASSEMBLY;
		$kept = self::assembly( $on );
		ksort( $on );
		ksort( $kept );
		self::assertSame( $on, $kept, 'one the domain reads is kept' );
		self::assertSame( self::NO_ASSEMBLY, self::assembly( null ) );
		self::assertSame( self::NO_ASSEMBLY, self::assembly( array( 'schema_version' => 2 ) + $on ) );
		self::assertSame( self::NO_ASSEMBLY, self::assembly( array( 'fee' => '15,50' ) + $on ) );
		self::assertSame( self::NO_ASSEMBLY, self::assembly( array( 'lead_time' => str_repeat( 'a', 201 ) ) + $on ) );
		self::assertSame( self::NO_ASSEMBLY, self::assembly( self::NO_ASSEMBLY ) );
	}

	/**
	 * The assembly document a new kit starts from, as the stored terms give it.
	 *
	 * @param mixed $document The stored kit defaults' assembly.
	 * @return array<string, mixed>
	 */
	private static function assembly( mixed $document ): array {
		return BuildTerms::read( array( BuildTerms::KIT_DEFAULTS => array( 'assembly' => $document ) ) )->assembly;
	}
}
