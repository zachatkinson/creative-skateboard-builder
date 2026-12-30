<?php
/**
 * A deck bought alone, with the shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Automattic\WooCommerce\StoreApi\Exceptions\RouteException;
use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\OrderRefusal;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\Cart;
use CreativeBranding\SkateboardBuilder\Service\ArtRequired;
use CreativeBranding\SkateboardBuilder\Service\GraphicCheckout;
use CreativeBranding\SkateboardBuilder\Support\AddedPart;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;
use CreativeBranding\SkateboardBuilder\Words\TakeOverWords;
use WC_Product;
use WP_REST_Request;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #374 (D-3810): the deck that takes the shopper's graphic goes to the cart alone with the graphic placed on it for a
 * kit that offers it, judged by the complete's own rule (`GraphicCheckout::refusal()`: on this deck, a resolution the
 * shop takes, the proof checked, the rights confirmed). The add says which kit under `cbuild[alone]`. Its line is one
 * deck and carries the graphic as a complete's deck line does, so the order's graphic code reads it unchanged. A
 * complete added later with the same graphic takes that line over, so the cart never holds a second printed deck: once
 * the add has passed every check, so a refused add leaves the line (D-4016).
 *
 * @since 1.13.0
 */
final class DeckAloneHooks implements Hookable {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param Closure(): ArtRequired     $rule     Which kits offer a deck the shopper's artwork.
	 * @param Closure(): GraphicCheckout $checkout Judges the graphic placed on a deck, and makes its line.
	 * @param Closure(): DeckAloneLines  $lines    What this request judged.
	 * @param Closure(): Cart            $cart     The shop's cart, to take a line over.
	 */
	public function __construct( private Closure $rule, private Closure $checkout, private Closure $lines, private Closure $cart ) {}

	/**
	 * Attach hooks.
	 *
	 * @since 1.13.0
	 */
	public function register(): void {
		// src/StoreApi/Routes/V1/CartAddItem.php:116: the Store API's add, before the cart's own check.
		add_filter( 'woocommerce_store_api_add_to_cart_data', array( $this, 'sent' ), 20, 2 );
		// Before ArtRequiredHooks (11), which refuses the deck on its own unless judged here.
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate' ), 10, 4 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'itemData' ), 20, 3 );
		// includes/class-wc-cart.php:1212.
		add_filter( 'woocommerce_add_to_cart_quantity', array( $this, 'quantity' ), 20, 3 );
		// includes/class-wc-cart.php:1483, after CartHooks (10) has added the build's parts.
		add_action( 'woocommerce_add_to_cart', array( $this, 'added' ), 30, 6 );
		// src/StoreApi/Utilities/CartController.php:403, the Store API's last check before it adds: late, after a shop's own.
		add_action( 'woocommerce_store_api_validate_add_to_cart', array( $this, 'validated' ), 100, 2 );
		// One deck after the add too (the 1.13.0 audit's SEC-1, D-3873): src/StoreApi/Utilities/QuantityLimits.php:281
		// for the Store API's carts, and includes/class-wc-form-handler.php:1129 for the classic cart's Update cart.
		add_filter( 'woocommerce_store_api_product_quantity_editable', array( $this, 'editable' ), 20, 3 );
		add_filter( 'woocommerce_store_api_product_quantity_maximum', array( $this, 'maximum' ), 20, 3 );
		add_filter( 'woocommerce_stock_amount_cart_item', array( $this, 'updated' ), 20, 2 );
	}

	/**
	 * The Store API's add of a deck alone: refused with the route's own kind of error where its graphic may not be
	 * ordered, else kept, one deck.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $data    What the route will add.
	 * @param mixed $request The request.
	 *
	 * @throws RouteException When the graphic may not be ordered.
	 */
	public function sent( mixed $data, mixed $request ): mixed {
		if ( ! is_array( $data ) || ! $request instanceof WP_REST_Request ) {
			return $data;
		}
		// A variation named by its product and its attributes is judged and kept by its own ID, as its line has it (TST-2).
		$part   = StoreVariation::of( Cast::int( $data['id'] ?? null ), $data['variation'] ?? null );
		$answer = $this->answer()->store( $part, $request->get_param( CartHooks::REQUEST ) );
		if ( $answer instanceof OrderRefusal ) {
			$error = GraphicRefused::error( $answer );
			throw $error;
		}
		if ( $answer instanceof GraphicLine ) {
			$this->keep( $part, $answer );
			$data['quantity'] = 1;
		}
		return $data;
	}

	/**
	 * The plain form's add of a deck alone: refused in words where its graphic may not be ordered, else kept. Its
	 * ticks count only from the shop's own pages, as a complete's do (SEC-9, D-2838).
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $passed    Whether it may be added so far.
	 * @param mixed $product   The product's ID.
	 * @param mixed $quantity  How many.
	 * @param mixed $variation The variation's ID.
	 */
	public function validate( mixed $passed, mixed $product, mixed $quantity = 1, mixed $variation = 0 ): mixed {
		unset( $quantity );
		$part = AddedPart::of( $product, $variation );
		// The Store API's add was judged by `sent()`; its request posts no form, so nothing is judged here again.
		if ( true !== $passed ) {
			return $passed;
		}
		$answer = $this->answer()->form( $part );
		if ( $answer instanceof GraphicLine ) {
			$this->keep( $part, $answer );
		}
		if ( ! $answer instanceof OrderRefusal ) {
			return $passed;
		}
		GraphicRefused::notice( $answer );
		return false;
	}

	/**
	 * The deck's line carries the graphic judged for it.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $item      The cart item data.
	 * @param mixed $product   The product's ID.
	 * @param mixed $variation The variation's ID, or 0.
	 */
	public function itemData( mixed $item, mixed $product, mixed $variation = 0 ): mixed {
		$line = ( $this->lines )()->of( AddedPart::of( $product, $variation ) );
		if ( ! is_array( $item ) || null === $line || isset( $item[ Options::CART_SLOT ] ) ) {
			return $item;
		}
		$item[ GraphicLineKeys::CART ] = $line->toArray();
		return $item;
	}

	/**
	 * One printed deck a graphic, whatever the form asked.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $quantity  How many.
	 * @param mixed $product   The product's ID.
	 * @param mixed $variation The variation's ID, or 0.
	 */
	public function quantity( mixed $quantity, mixed $product, mixed $variation = 0 ): mixed {
		return null === ( $this->lines )()->of( AddedPart::of( $product, $variation ) ) ? $quantity : 1;
	}

	/**
	 * The Store API's add of a deck alone again with the same graphic, once every check has passed: the earlier line
	 * goes, so the route adds the deck as a line of its own, one deck, and does not count it twice (the M23 audit's F7,
	 * D-4016). Taken out sooner, a check refusing the add left neither line.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $product The product, or the variation, being added.
	 * @param mixed $request The add's request.
	 */
	public function validated( mixed $product, mixed $request = null ): void {
		unset( $request );
		$line = $product instanceof WC_Product ? ( $this->lines )()->of( $product->get_id() ) : null;
		foreach ( null === $line ? array() : DeckAloneTakeOver::again( $line ) as $again ) {
			( $this->cart )()->remove( $again );
		}
	}

	/**
	 * A line just added with a graphic takes over the lines of decks bought alone with the same graphic: a complete's
	 * deck line, or the plain form's deck alone again, which a line WooCommerce added to holds once, one deck (the M23
	 * audit's F7, D-4016). From 1.14.0 a complete's says so in the shop's notices (#415, D-4077); from 1.15.0 by the plain
	 * form's add alone, as the builder says it for the Store API's, which prints nothing (#432, D-4238).
	 *
	 * @since 1.13.0
	 * @since 1.14.0 A complete's takeover adds a notice.
	 * @since 1.15.0 Not by the Store API's add.
	 *
	 * @param mixed $key       The line's cart key.
	 * @param mixed $product   The product's ID.
	 * @param mixed $quantity  How many.
	 * @param mixed $variation The variation's ID.
	 * @param mixed $chosen    The variation's attributes.
	 * @param mixed $item      The line's data.
	 */
	public function added( mixed $key, mixed $product = 0, mixed $quantity = 1, mixed $variation = 0, mixed $chosen = array(), mixed $item = array() ): void {
		unset( $product, $quantity, $variation, $chosen );
		$over = DeckAloneTakeOver::over( Cast::str( $key ), $item );
		foreach ( $over as $line ) {
			( $this->cart )()->remove( $line );
		}
		$alone = AloneLine::graphic( $item );
		$said  = TakeOverWords::said( $over, null !== $alone );
		// The Store API's request prints nothing, so a notice left in the session showed on whatever page came next; the
		// builder says it as the add is done (#432, D-4238). includes/class-woocommerce.php:720.
		if ( null !== $said && ! WC()->is_store_api_request() ) {
			wc_add_notice( esc_html( $said ), 'notice' );
		}
		if ( null !== $alone ) {
			( $this->cart )()->setQuantity( Cast::str( $key ), 1 );
		}
	}

	/**
	 * A deck bought alone's quantity is not the shopper's to set in the Store API's carts: one printed deck a graphic.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $editable What WooCommerce says.
	 * @param mixed $product  The product.
	 * @param mixed $item     The cart item, or null for a product not in the cart.
	 */
	public function editable( mixed $editable, mixed $product = null, mixed $item = null ): mixed {
		unset( $product );
		return null === AloneLine::graphic( $item ) ? $editable : false;
	}

	/**
	 * The most of a deck bought alone the Store API's carts allow: one.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $maximum What WooCommerce says.
	 * @param mixed $product The product.
	 * @param mixed $item    The cart item, or null for a product not in the cart.
	 */
	public function maximum( mixed $maximum, mixed $product = null, mixed $item = null ): mixed {
		unset( $product );
		return null === AloneLine::graphic( $item ) ? $maximum : 1;
	}

	/**
	 * The quantity the classic cart's Update cart sets on a deck bought alone: one, or none to take it out.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $quantity The quantity asked for.
	 * @param mixed $key      The line's cart key.
	 */
	public function updated( mixed $quantity, mixed $key = '' ): mixed {
		$line = ShopCart::item( Cast::str( $key ) );
		return null === AloneLine::graphic( $line ) || ! is_numeric( $quantity ) || $quantity <= 0 ? $quantity : 1;
	}

	/**
	 * Keep what the deck carries for its line. A line the cart holds already with the same graphic alone is taken over
	 * once the add has passed every check, never while it is judged (`validated()`, `added()`).
	 *
	 * @param int         $part The deck's product or variation ID.
	 * @param GraphicLine $line What it carries.
	 */
	private function keep( int $part, GraphicLine $line ): void {
		( $this->lines )()->keep( $part, $line );
	}

	/**
	 * The judging, asked of its own class: hooks hold no rule (D-3546).
	 */
	private function answer(): DeckAloneAnswer {
		return new DeckAloneAnswer( ( $this->rule )(), ( $this->checkout )() );
	}
}
