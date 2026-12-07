<?php
/**
 * A build with a graphic placed waits out of the cart.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Service\ArtPlacing;
use CreativeBranding\SkateboardBuilder\Support\KitType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Refuses to add a kit to the cart while the shopper's own graphic is placed on its deck, until the shop can approve
 * and print one (spec: Module A, A3; D-2156). It runs before the build's own check, by the form and by the Store
 * API's add-item, which both ask `woocommerce_add_to_cart_validation`, and says why in words.
 *
 * @since 1.9.0
 */
final class GraphicCartHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Closure(): ArtPlacing $placing Knows what is placed on a kit's deck.
	 */
	public function __construct( private Closure $placing ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 1.9.0
	 */
	public function register(): void {
		// includes/class-wc-form-handler.php:1094, src/StoreApi/Utilities/CartController.php:338 (WooCommerce 11.3.1), before CartHooks (10).
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 4, 2 );
	}

	/**
	 * Refuse a kit whose deck holds a graphic.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $passed  Whether it may be added so far.
	 * @param mixed $product The product's ID.
	 */
	public function validate( mixed $passed, mixed $product ): mixed {
		$id = is_numeric( $product ) ? (int) $product : 0;
		if ( true !== $passed || ! KitType::is( $id ) || ! ( $this->placing )()->holds( $id ) ) {
			return $passed;
		}
		wc_add_notice( esc_html__( 'This shop can\'t take orders for your own graphic yet. Remove the graphic from the deck to add this build to your cart.', 'creative-skateboard-builder' ), 'error' );
		return false;
	}
}
