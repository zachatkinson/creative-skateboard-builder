<?php
/**
 * A deck that takes the shopper's graphic, on its own page.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Service\ArtRequired;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The deck's page sells it only with artwork (#373, Zach's calls of 20 Dec, D-3808). On a deck that takes the
 * shopper's graphic, in a kit that offers one, "Build a complete with this deck" says **Add artwork to this board**,
 * and opens that kit's deck step with the deck picked, its upload in view (#375): where the first kit by menu order
 * offers no graphic, the first that does. Add to cart and the quantity are not
 * printed: on a simple deck WooCommerce's form is left out, its stock line kept, and the button prints where it did,
 * on `woocommerce_after_add_to_cart_form`; on a variable deck the form keeps its choices and loses its button
 * (templates/single-product/add-to-cart/variation-add-to-cart-button.php). The block theme's Add to cart form block
 * draws the same actions (src/Blocks/BlockTypes/AddToCartForm.php:227, WooCommerce 11.2.1), so one rule holds both.
 * The server refuses a bare add too (`Cart\ArtRequiredHooks`). The rule is `ArtworkStartAnswer`'s; the hooks act on it
 * (the M23 audit's F4, D-4013).
 *
 * @since 1.13.0
 */
final class ArtworkStart implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param Closure(): ArtRequired $rule Which decks are sold only with artwork, and by which kits.
	 */
	public function __construct( private Closure $rule ) {}

	/**
	 * Attach hooks: before `StartButton` places the button, and ahead of a shop's own filter, which answers last.
	 *
	 * @since 1.13.0
	 */
	public function register(): void {
		add_action( 'wp', array( $this, 'page' ), 9 );
		add_filter( 'cbuild_start_button', array( $this, 'button' ), 5, 2 );
	}

	/**
	 * On a deck's page that sells it only with artwork, WooCommerce's Add to cart and quantity left out.
	 *
	 * @since 1.13.0
	 */
	public function page(): void {
		$product = is_singular( 'product' ) ? wc_get_product( get_queried_object_id() ) : null;
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		$form = ArtworkStartAnswer::form( ( $this->rule )()->bare( $product->get_id() ), $product->is_type( 'variable' ) );
		if ( ArtworkStartAnswer::VARIABLE === $form ) {
			// includes/wc-template-hooks.php:188 (WooCommerce 11.2.1).
			remove_action( 'woocommerce_single_variation', 'woocommerce_single_variation_add_to_cart_button', 20 );
		}
		if ( ArtworkStartAnswer::SIMPLE === $form ) {
			// includes/wc-template-hooks.php:183 (WooCommerce 11.2.1).
			remove_action( 'woocommerce_simple_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );
			add_action( 'woocommerce_simple_add_to_cart', array( $this, 'simple' ), 30 );
		}
	}

	/**
	 * In place of a simple deck's form: its stock line, as the form's template prints it, and the actions before and
	 * after the form, the button on the one after, as templates/single-product/add-to-cart/simple.php fires both (the
	 * M23 audit's F6, D-4015).
	 *
	 * @since 1.13.0
	 */
	public function simple(): void {
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product instanceof WC_Product ) {
			return;
		}
		echo wp_kses_post( wc_get_stock_html( $product ) );
		if ( $product->is_in_stock() ) {
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, which the form's template fires before it.
			do_action( 'woocommerce_before_add_to_cart_form' );
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WooCommerce's own, which the form's template fires after it.
			do_action( 'woocommerce_after_add_to_cart_form' );
		}
	}

	/**
	 * "Build a complete with this deck" on a deck that takes the shopper's graphic, in a kit that offers one, says Add
	 * artwork to this board, and opens a kit that offers one.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $button  The button, or false.
	 * @param mixed $product The product's ID.
	 */
	public function button( mixed $button, mixed $product ): mixed {
		unset( $product );
		return ArtworkStartAnswer::button( $button, ( $this->rule )()->kits( ... ), KitOrder::sort( ... ) );
	}
}
