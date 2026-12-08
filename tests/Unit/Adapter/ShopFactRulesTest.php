<?php
/**
 * What the shop's values make of a part.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Adapter\ShopFactRules;
use CreativeBranding\SkateboardBuilder\Port\PartFact;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2141): WooShopFacts' rules (S4-5) from the values WooCommerce holds.
 */
#[CoversClass( ShopFactRules::class )]
final class ShopFactRulesTest extends TestCase {

	/**
	 * A part a shopper could buy, changed as a case asks.
	 *
	 * @param array<string, mixed> $changed What differs.
	 * @return array<string, mixed>
	 */
	private static function read( array $changed = array() ): array {
		return $changed + array(
			'variation'   => false,
			'parent'      => 0,
			'price'       => 4500,
			'attributes'  => array( 'pa_size' => '8-0' ),
			'variable'    => false,
			'kit'         => false,
			'status'      => 'publish',
			'visibility'  => 'visible',
			'password'    => '',
			'purchasable' => true,
			'in_stock'    => true,
			'managing'    => false,
			'backorders'  => false,
			'quantity'    => null,
			'owner'       => null,
			'available'   => static fn(): bool => true,
			'brand'       => 'acme',
			'specs'       => array( 'width' => '8.0' ),
			'rank'        => null,
		);
	}

	/**
	 * One product's fact.
	 *
	 * @param array<string, mixed> $read What WooCommerce holds.
	 */
	private static function fact( array $read ): PartFact {
		return ShopFactRules::of( array( 5 ), array( 5 => $read ), 100 )[5];
	}

	public function test_a_product_asked_for_and_not_there_is_no_part_and_one_read_is_as_the_shop_says(): void {
		$facts = ShopFactRules::of( array( 5, 9 ), array( 5 => self::read( array( 'rank' => 3 ) ) ), 100 );

		self::assertEquals( new PartFact( 9, 0, false, '', 0, false, null, array(), array(), 100 ), $facts[9] );
		self::assertEquals( new PartFact( 5, 0, true, 'acme', 4500, true, null, array(), array( 'width' => '8.0' ), 100, 3 ), $facts[5] );
		self::assertSame( array( 5, 9 ), array_keys( $facts ) );
		self::assertEquals(
			array( 7 => new PartFact( 7, 0, false, 'acme', 0, true, null, array(), array( 'width' => '8.0' ), 1, null ) ),
			ShopFactRules::of( array(), array( 7 => self::read( array( 'price' => -1 ) ) ), 1 ),
			'a variation read, not asked for, is said too; a price below nothing is no part, at nothing'
		);
	}

	public function test_a_variation_is_its_products_with_its_own_values_and_its_products_listing(): void {
		$owner = array(
			'status'     => 'publish',
			'visibility' => 'visible',
			'password'   => '',
		);
		$fact  = self::fact(
			self::read(
				array(
					'variation'  => true,
					'parent'     => 4,
					'status'     => 'publish',
					'visibility' => 'hidden',
					'password'   => 'secret',
					'attributes' => array(
						'pa_size' => '8-25',
						7         => 8,
						'colour'  => array( 'red' ),
					),
					'owner'      => $owner,
				)
			)
		);

		self::assertSame( array( 4, true ), array( $fact->of, $fact->sellable ) );
		self::assertSame(
			array(
				'pa_size' => '8-25',
				'colour'  => '',
			),
			$fact->attributes,
			'each named value as text; WooCommerce names none by a number'
		);
		self::assertFalse( self::fact( self::read( array( 'variation' => true, 'parent' => 4 ) ) )->sellable, 'a variation whose product is gone' );
		self::assertSame( 0, self::fact( self::read( array( 'parent' => 4 ) ) )->of, 'a product is no one\'s' );
		self::assertFalse( self::fact( self::read( array( 'variation' => true, 'owner' => array( 'status' => 'draft' ) + $owner ) ) )->sellable );
		self::assertFalse( self::fact( self::read( array( 'variation' => true, 'owner' => array( 'visibility' => 'hidden' ) + $owner ) ) )->sellable );
		self::assertFalse( self::fact( self::read( array( 'variation' => true, 'owner' => array( 'password' => 'x' ) + $owner ) ) )->sellable );
		self::assertFalse( self::fact( self::read( array( 'variation' => true, 'status' => 'private', 'owner' => $owner ) ) )->sellable );
	}

	// The 1.9.0 audit's ALL-E3 (D-2377): a variation set to "Any" of an attribute is no part, as WooCommerce's cart
	// refuses it without the value a shopper chooses on the product's page (class-wc-cart.php:1306-1325 at 11.3.1).
	public function test_a_variation_that_takes_any_value_of_an_attribute_is_no_part(): void {
		$owner = array(
			'status'     => 'publish',
			'visibility' => 'visible',
			'password'   => '',
		);
		$any   = static fn( array $attributes ): bool => self::fact(
			self::read(
				array(
					'variation'  => true,
					'parent'     => 4,
					'attributes' => $attributes,
					'owner'      => $owner,
				)
			)
		)->sellable;
		self::assertFalse( $any( array( 'pa_size' => '' ) ), 'any size' );
		self::assertFalse( $any( array( 'pa_size' => '8-25', 'colour' => '' ) ), 'one of two taking any' );
		self::assertTrue( $any( array( 'pa_size' => '8-25' ) ), 'a value of its own' );
		self::assertTrue( $any( array() ), 'no attribute at all' );
		self::assertTrue( $any( array( 'colour' => array( 'red' ) ) ), 'a value WooCommerce never gives is not "Any"' );
		self::assertTrue( self::fact( self::read( array( 'attributes' => array( 'pa_size' => '' ) ) ) )->sellable, 'a product\'s own attributes are no variation\'s' );
	}

	/**
	 * Parts a shopper could not buy.
	 *
	 * @return array<string, array{array<string, mixed>}>
	 */
	public static function unsold(): array {
		return array(
			'a variable product'  => array( array( 'variable' => true ) ),
			'a kit'               => array( array( 'kit' => true ) ),
			'not published'       => array( array( 'status' => 'draft' ) ),
			'hidden'              => array( array( 'visibility' => 'hidden' ) ),
			'with a password'     => array( array( 'password' => 'x' ) ),
			'not purchasable'     => array( array( 'purchasable' => false ) ),
			'kept out'            => array( array( 'available' => static fn(): bool => false ) ),
		);
	}

	/**
	 * Which parts a plugin is asked of.
	 *
	 * @param array<string, mixed> $changed What differs.
	 */
	#[DataProvider( 'unsold' )]
	public function test_a_part_a_shopper_could_not_buy_is_no_part_and_a_plugin_is_asked_only_of_one_otherwise_sellable( array $changed ): void {
		$asked     = 0;
		$available = $changed['available'] ?? static fn(): bool => true;
		$counted   = static function () use ( &$asked, $available ): bool {
			++$asked;
			return $available instanceof Closure ? (bool) $available() : true;
		};

		self::assertFalse( self::fact( self::read( array( 'available' => $counted ) + $changed ) )->sellable );
		self::assertSame( isset( $changed['available'] ) ? 1 : 0, $asked );
	}

	public function test_stock_is_counted_only_where_it_is_managed_and_no_backorder_is_taken(): void {
		self::assertSame( 3, self::fact( self::read( array( 'managing' => true, 'quantity' => '3' ) ) )->stock );
		self::assertSame( 0, self::fact( self::read( array( 'managing' => true, 'quantity' => -2 ) ) )->stock );
		self::assertNull( self::fact( self::read( array( 'managing' => true, 'backorders' => true, 'quantity' => 3 ) ) )->stock );
		self::assertNull( self::fact( self::read( array( 'quantity' => 3 ) ) )->stock );
		self::assertSame( array( false, 0 ), array( self::fact( self::read( array( 'in_stock' => false, 'price' => 0 ) ) )->inStock, self::fact( self::read( array( 'price' => 0 ) ) )->price ) );
		self::assertTrue( self::fact( self::read( array( 'price' => 0 ) ) )->sellable, 'a free part is one' );
	}

	public function test_a_products_brand_is_its_first_term(): void {
		self::assertSame(
			array(
				4 => 'acme',
				6 => 'zed',
			),
			ShopFactRules::brands( array( array( 4, 'acme' ), array( 6, 'zed' ), array( 4, 'beta' ) ) )
		);
	}
}
