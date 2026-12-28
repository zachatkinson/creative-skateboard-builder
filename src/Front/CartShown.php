<?php
/**
 * Whether a product's page draws WooCommerce's Add to cart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether WooCommerce's Add to cart is still on a product's page, read from the actions that print it once the page's
 * hooks are placed: a simple product's form (includes/wc-template-hooks.php:183, WooCommerce 11.2.1) and a variable
 * product's button for the variation chosen (:188). `ArtworkStart` takes them off a deck sold only with artwork, and a
 * shop may too; the block theme's Add to cart form block fires the same actions. Where it is off, the start button
 * stands in for it and is drawn as the page's main action (#419, D-4122).
 *
 * @since 1.14.0
 */
final class CartShown {

	/**
	 * Whether the product's page draws Add to cart.
	 *
	 * @since 1.14.0
	 *
	 * @param WC_Product $product The product.
	 */
	public static function on( WC_Product $product ): bool {
		return self::drawn( $product->get_type() );
	}

	/**
	 * Whether a product of this type has its Add to cart on the page, by the action that prints it: a variable
	 * product's, a simple product's, and for any other type, whose form the plugin never takes off, yes.
	 *
	 * @since 1.14.0
	 *
	 * @param string $type The product's type, as WooCommerce names it.
	 */
	public static function drawn( string $type ): bool {
		return match ( $type ) {
			'variable' => false !== has_action( 'woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button' ),
			'simple'   => false !== has_action( 'woocommerce_simple_add_to_cart', 'woocommerce_simple_add_to_cart' ),
			default    => true,
		};
	}
}
