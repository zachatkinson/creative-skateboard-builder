<?php
/**
 * A published simple product at a price, for an integration test.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

/**
 * One maker where `CartTestCase::looseProduct()` and `WooPartSlotsTest::part()` each wrote it (the 1.14.0 whole
 * read's TINT-27).
 */
final class PlainProduct {

	/**
	 * The product, saved: its ID.
	 *
	 * @param string $name  Its name.
	 * @param string $price Its price.
	 */
	public static function of( string $name, string $price ): int {
		$product = new \WC_Product_Simple();
		$product->set_name( $name );
		$product->set_status( 'publish' );
		$product->set_regular_price( $price );
		$product->save();
		return $product->get_id();
	}
}
