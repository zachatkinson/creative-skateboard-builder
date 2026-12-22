<?php
/**
 * A deck that takes the shopper's graphic, in the shop's lists of products.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Service\ArtRequired;
use CreativeBranding\SkateboardBuilder\Words\ArtRequiredWords;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A deck sold only with artwork (#373, D-3808) has no Add to cart on its page (`ArtworkStart`), and none in the shop's
 * lists either (the M23 audit's F9, D-4017): in an archive, related products and the Product Collection block, its button
 * says Add artwork to this board and goes to the deck's page, with no add from the list. WooCommerce's loop template
 * and its Product Button block both read the product's add-to-cart address, words and its `ajax_add_to_cart` support
 * (templates/loop/add-to-cart.php; src/Blocks/BlockTypes/ProductButton.php:101-133, WooCommerce 11.4.0), and the Store
 * API's products answer the same, so these filters hold all three. The server refuses a bare add too
 * (`Cart\ArtRequiredHooks`).
 *
 * @since 1.13.0
 */
final class ArtworkLoop implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param Closure(): ArtRequired $rule Which decks are sold only with artwork.
	 */
	public function __construct( private Closure $rule ) {}

	/**
	 * Attach hooks: includes/class-wc-product-simple.php:51, :62 and :83, includes/abstracts/abstract-wc-product.php:1791
	 * (WooCommerce 11.4.0).
	 *
	 * @since 1.13.0
	 */
	public function register(): void {
		add_filter( 'woocommerce_product_add_to_cart_url', array( $this, 'url' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'text' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_description', array( $this, 'description' ), 20, 2 );
		add_filter( 'woocommerce_product_supports', array( $this, 'supports' ), 20, 3 );
	}

	/**
	 * The deck's page, where its artwork is added, in place of an add from the list.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $url     WooCommerce's address.
	 * @param mixed $product The product.
	 */
	public function url( mixed $url, mixed $product = null ): mixed {
		return $this->bare( $product ) && $product instanceof WC_Product ? $product->get_permalink() : $url;
	}

	/**
	 * Add artwork to this board, as the deck's page says.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $text    WooCommerce's words.
	 * @param mixed $product The product.
	 */
	public function text( mixed $text, mixed $product = null ): mixed {
		return $this->bare( $product ) ? ArtRequiredWords::button() : $text;
	}

	/**
	 * What the button does, for a screen reader, naming the deck.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $text    WooCommerce's words.
	 * @param mixed $product The product.
	 */
	public function description( mixed $text, mixed $product = null ): mixed {
		return $this->bare( $product ) && $product instanceof WC_Product ? ArtRequiredWords::describe( $product->get_name() ) : $text;
	}

	/**
	 * No add to the cart from the list.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $supported Whether WooCommerce says the product supports the feature.
	 * @param mixed $feature   The feature.
	 * @param mixed $product   The product.
	 */
	public function supports( mixed $supported, mixed $feature = '', mixed $product = null ): mixed {
		return 'ajax_add_to_cart' === $feature && $this->bare( $product ) ? false : $supported;
	}

	/**
	 * Whether the product is a deck sold only with artwork.
	 *
	 * @param mixed $product The product.
	 */
	private function bare( mixed $product ): bool {
		return $product instanceof WC_Product && ( $this->rule )()->bare( $product->get_id() );
	}
}
