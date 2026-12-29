<?php
/**
 * The variation a Store API add names by its attributes.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Cart\StoreVariation;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;
use WC_Product_Attribute;
use WC_Product_Data_Store_CPT;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * The 1.14.0 rotation read's ROT-S-15: `StoreVariation` made its own `WC_Product_Data_Store_CPT`, so a shop whose
 * product data store another plugin replaces (`woocommerce_product_data_store`) was matched against the posts' store
 * anyway, as D-3874 says WooCommerce's own `get_variation_id_from_variation_data()` does not. No test named the class.
 */
final class StoreVariationTest extends IntegrationTestCase {

	/**
	 * A deck sold in sizes, with an 8.25 variation.
	 *
	 * @return array{int, int} The product's and the variation's IDs.
	 */
	private static function sizes(): array {
		$size = new WC_Product_Attribute();
		$size->set_name( 'Size' );
		$size->set_options( array( '8.0', '8.25' ) );
		$size->set_visible( true );
		$size->set_variation( true );
		$product = new WC_Product_Variable();
		$product->set_name( 'Deck ' . wp_generate_password( 4, false ) );
		$product->set_attributes( array( $size ) );
		$parent    = $product->save();
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $parent );
		$variation->set_regular_price( '60' );
		$variation->set_attributes( array( 'size' => '8.25' ) );
		return array( $parent, $variation->save() );
	}

	public function test_the_variation_is_found_by_its_attributes_and_a_product_with_none_is_itself(): void {
		[ $parent, $sized ] = self::sizes();
		self::assertSame( $sized, StoreVariation::of( $parent, array( array( 'attribute' => 'Size', 'value' => '8.25' ) ) ) );
		self::assertSame( $parent, StoreVariation::of( $parent, array( array( 'attribute' => 'Size', 'value' => '9' ) ) ), 'no such variation' );
		self::assertSame( $parent, StoreVariation::of( $parent, array() ), 'nothing named' );
	}

	public function test_the_shops_own_product_data_store_is_asked(): void {
		[ $parent ] = self::sizes();
		$store      = new class() extends WC_Product_Data_Store_CPT {

			/**
			 * The variation this store answers for any product.
			 *
			 * @param mixed $product    The product.
			 * @param mixed $match_attributes The attributes.
			 */
			public function find_matching_product_variation( $product, $match_attributes = array() ) {
				unset( $product, $match_attributes );
				return 4242;
			}
		};
		add_filter( 'woocommerce_product_data_store', static fn(): object => $store );
		self::assertSame( 4242, StoreVariation::of( $parent, array( array( 'attribute' => 'Size', 'value' => '8.25' ) ) ) );
	}
}
