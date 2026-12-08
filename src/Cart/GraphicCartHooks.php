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
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 4, 6 );
	}

	/**
	 * Refuse a build whose deck holds a graphic, read from the build the Store API put on the line or the picks the
	 * form posted, as the build's own check reads them.
	 *
	 * @since 1.9.0
	 *
	 * @param mixed $passed    Whether it may be added so far.
	 * @param mixed $product   The product's ID.
	 * @param mixed $quantity  How many.
	 * @param mixed $variation The variation's ID.
	 * @param mixed $chosen    The variation's attributes.
	 * @param mixed $item      The line's data, which the Store API fills before it asks.
	 */
	public function validate( mixed $passed, mixed $product, mixed $quantity = 1, mixed $variation = 0, mixed $chosen = array(), mixed $item = array() ): mixed {
		unset( $quantity, $variation, $chosen );
		$id = is_numeric( $product ) ? (int) $product : 0;
		if ( true !== $passed || ! KitType::is( $id ) || ! ( $this->placing )()->holds( $id, self::picks( $id, $item ) ) ) {
			return $passed;
		}
		wc_add_notice( esc_html__( 'This shop can\'t take orders for your own graphic yet. Remove the graphic from the deck to add this build to your cart.', 'creative-skateboard-builder' ), 'error' );
		return false;
	}

	/**
	 * The build's picks: the Store API's line's where its build is this kit's, as `CartHooks::validate()` takes it, or
	 * the form's, each by its one reader (COH-9, D-2288).
	 *
	 * @param int   $kit  The kit's ID.
	 * @param mixed $item The line's data.
	 * @return array<mixed>
	 */
	private static function picks( int $kit, mixed $item ): array {
		$built = LineRoles::build( $item );
		return null !== $built && $kit === $built->kit ? $built->picks : PostedBuild::picks();
	}
}
