<?php
/**
 * The variation a Store API add names by its product and its attributes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use WC_Data_Store;
use WC_Product;
use WC_Product_Attribute;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Store API's add-item names a variation by its variable product's ID and its attributes, and WooCommerce turns
 * them into the variation's ID only after `woocommerce_store_api_add_to_cart_data`
 * (`CartController::parse_variation_data()`, src/StoreApi/Utilities/CartController.php:1293 in WooCommerce 11.4.0).
 * A deck bought alone is judged and kept by the deck's own ID in that filter (#374, D-3810), so it reads the
 * attributes as WooCommerce does (`sanitize_variation_data()`, :1454: by `attribute_` and the attribute's name, or by its
 * label, a term's value as its slug) and finds the variation through the product data store's
 * `find_matching_product_variation()`, as `get_variation_id_from_variation_data()` does (:1405). The 1.13.0 audit's
 * TST-2 (D-3874).
 *
 * @since 1.13.0
 */
final class StoreVariation {

	/**
	 * The variation's ID where the product is variable and the attributes sent match one; else the ID sent, which
	 * WooCommerce's own add then reads or refuses.
	 *
	 * @since 1.13.0
	 *
	 * @param int   $id        The product's ID the add names.
	 * @param mixed $variation The add's `variation`: a list of `attribute` and `value`.
	 */
	public static function of( int $id, mixed $variation ): int {
		$product = wc_get_product( $id );
		if ( ! $product instanceof WC_Product || ! $product->is_type( 'variable' ) || ! is_array( $variation ) || array() === $variation ) {
			return $id;
		}
		$sent  = wp_list_pluck( array_filter( $variation, 'is_array' ), 'value', 'attribute' );
		$match = array();
		foreach ( $product->get_attributes() as $attribute ) {
			if ( $attribute instanceof WC_Product_Attribute && $attribute->get_variation() ) {
				$name  = wc_variation_attribute_name( $attribute->get_name() );
				$label = wc_attribute_label( $attribute->get_name() );
				$value = $sent[ $name ] ?? $sent[ $label ] ?? $sent[ strtolower( $label ) ] ?? null;
				if ( null !== $value ) {
					$match[ $name ] = $attribute->is_taxonomy() ? sanitize_title( Cast::str( $value ) ) : wp_strip_all_tags( html_entity_decode( Cast::str( $value ), ENT_QUOTES, get_bloginfo( 'charset' ) ) );
				}
			}
		}
		// The shop's product data store, as WooCommerce's own lookup loads it, so a store another plugin puts in its place
		// through `woocommerce_product_data_store` is the one asked (the 1.14.0 rotation read's ROT-S-15).
		// WC_Data_Store passes the call to the store it loaded by its magic __call(), named here so it is read as a call.
		$found = Cast::int( WC_Data_Store::load( 'product' )->__call( 'find_matching_product_variation', array( $product, $match ) ) );
		return $found > 0 ? $found : $id;
	}
}
