<?php
/**
 * A deck that takes the shopper's graphic goes to the cart only with it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Service\ArtRequired;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Artwork required on the server (#373, D-3808), never the browser alone: WooCommerce's add-to-cart check, which the
 * plain form's post and the Store API's add-item both ask (includes/class-wc-form-handler.php, and
 * src/StoreApi/Utilities/CartController.php:335, which turns the notice into the route's error). A complete on a deck
 * that takes the shopper's graphic, in a kit that offers one, with none placed on it, is refused; so is that deck
 * added on its own, unless it goes with its graphic (`DeckAloneHooks`, #374). The builder adds a complete's deck line itself, after the kit's, without the check, and a part's
 * line WooCommerce's Order again puts back is judged with its kit's.
 *
 * @since 1.13.0
 */
final class ArtRequiredHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param Closure(): ArtRequired     $rule     Which decks are sold only with artwork.
	 * @param Closure(): GraphicCheckout $checkout Knows the graphic placed on a build's deck.
	 * @param Closure(): DeckAloneLines  $alone    The decks this request judged may go alone, with their graphic (#374).
	 */
	public function __construct( private Closure $rule, private Closure $checkout, private Closure $alone ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 1.13.0
	 */
	public function register(): void {
		// After CartHooks (10) has judged the build, which a build that can't be priced fails in its own words.
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 11, 6 );
	}

	/**
	 * The add judged: refused in words where the deck goes without its artwork.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $passed    Whether it may be added so far.
	 * @param mixed $product   The product's ID.
	 * @param mixed $quantity  How many.
	 * @param mixed $variation The variation's ID.
	 * @param mixed $chosen    The variation's attributes.
	 * @param mixed $item      The line's data, which the Store API fills before it asks.
	 */
	public function validate( mixed $passed, mixed $product, mixed $quantity = 1, mixed $variation = 0, mixed $chosen = array(), mixed $item = array() ): mixed {
		unset( $quantity, $chosen );
		if ( true !== $passed || ( is_array( $item ) && isset( $item[ Options::CART_SLOT ] ) ) ) {
			return $passed;
		}
		$said = $this->answer()->said( Cast::int( $product ), Cast::int( $variation ), $item );
		if ( '' === $said ) {
			return true;
		}
		wc_add_notice( esc_html( $said ), 'error' );
		return false;
	}

	/**
	 * The rule, asked of its own class: hooks hold no rule (D-3546).
	 */
	private function answer(): ArtRequiredAnswer {
		return new ArtRequiredAnswer( ( $this->rule )(), ( $this->checkout )(), ( $this->alone )() );
	}
}
