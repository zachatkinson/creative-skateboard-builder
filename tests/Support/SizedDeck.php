<?php
/**
 * A deck sold in sizes, made in the integration site.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use WC_Product_Attribute;
use WC_Product_Variable;
use WC_Product_Variation;

/**
 * A variable deck with a Size attribute of 8.0 and 8.25, and a variation at $60 for each size asked, where '' is one
 * set to any size. AnyValueTest and StoreVariationTest each made it.
 */
final class SizedDeck {

	/**
	 * The deck and its variations.
	 *
	 * @param list<string> $sizes Each variation's size, '' for any.
	 * @return array{int, list<int>} The product's ID and its variations', in the order asked.
	 */
	public static function made( array $sizes ): array {
		$size = new WC_Product_Attribute();
		$size->set_name( 'Size' );
		$size->set_options( array( '8.0', '8.25' ) );
		$size->set_visible( true );
		$size->set_variation( true );
		$product = new WC_Product_Variable();
		$product->set_name( 'Deck ' . wp_generate_password( 4, false ) );
		$product->set_attributes( array( $size ) );
		$parent = $product->save();
		$made   = array();
		foreach ( $sizes as $value ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $parent );
			$variation->set_regular_price( '60' );
			$variation->set_attributes( array( 'size' => $value ) );
			$made[] = $variation->save();
		}
		return array( $parent, $made );
	}
}
