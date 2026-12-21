<?php
/**
 * The fields WooCommerce's own add to cart reads.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce's names for its add to cart's fields, as `WC_Form_Handler::add_to_cart_action()` reads them
 * (woocommerce/includes/class-wc-form-handler.php): the product, a variable product's variation, and how many. Written
 * once for the review's form and deck-alone mode's (the 1.13.0 whole read's F5-17). A class of its own, as
 * `FormFields` shipped before it and gains no constant (D-1351).
 *
 * @since 1.13.0
 */
final class CartFormKeys {

	/**
	 * The product to add: a simple product, a variable product's parent, or the kit.
	 *
	 * @since 1.13.0
	 */
	public const string ADD = 'add-to-cart';

	/**
	 * A variable product's variation.
	 *
	 * @since 1.13.0
	 */
	public const string VARIATION = 'variation_id';

	/**
	 * How many.
	 *
	 * @since 1.13.0
	 */
	public const string QUANTITY = 'quantity';
}
