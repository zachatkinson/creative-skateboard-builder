<?php
/**
 * A build shown in the carts.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Closure;
use CreativeBranding\SkateboardBuilder\Front\BuilderAddress;
use CreativeBranding\SkateboardBuilder\Hookable;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Service\CartWarnings;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Attaches the hooks that show a build grouped in all three carts (spec: Cart, checkout and orders, Showing it), each
 * answered by the piece whose job it is (the 1.6.0 audit's S4-4, D-1217). Nothing here keeps a build whole:
 * `LineHooks` does that on the server, whatever a cart shows.
 *
 * - The Cart and Checkout blocks read each line's role, build, parent, slot and name from the Store API
 *   (`CartLineExtension`), and the plugin's small script (`CartAssets`) gives them to WooCommerce's line filters.
 * - The Mini-Cart runs no line filter unless WooCommerce's checkout script is on the page (D-010), so a part's line
 *   says what it is part of in its item data (`ItemData`, with a kit's `KitLineData`), with a class the styles indent it by.
 * - A classic cart or checkout is drawn by PHP, through WooCommerce's line filters (`ClassicLines`).
 *
 * Each callback stays a method here, as the previous release's container attaches this class (D-208).
 *
 * @since 0.5.0
 */
final class ShowHooks implements Hookable {

	/**
	 * Where each kit's builder is, as its Build tab chose (1.2.0, #113): none in a copy an earlier release's container
	 * built, which asks `BuilderUrl::of()` as 1.1.0 did (D-208).
	 *
	 * @var BuilderAddress|null
	 */
	private ?BuilderAddress $address = null;

	/**
	 * The cart's builds, for the engine's warnings on a kit's line (1.14.0, #410): none in a copy an earlier release's
	 * container built (D-208).
	 *
	 * @var (Closure(): CartWarnings)|null
	 */
	private ?Closure $builds = null;

	/**
	 * Constructor.
	 *
	 * @since 0.5.0
	 *
	 * @param Closure(): Kits $kits The shop's kits, for a slot's label.
	 */
	public function __construct( private Closure $kits ) {}

	/**
	 * The same, sending shoppers to the Builder page each kit's Build tab chose (#113, D-348). Only this release's
	 * container calls it (D-208).
	 *
	 * @since 1.2.0
	 *
	 * @param BuilderAddress $address Where each kit's builder is.
	 */
	public function withAddress( BuilderAddress $address ): self {
		$copy          = clone $this;
		$copy->address = $address;
		return $copy;
	}

	/**
	 * The same, a kit's line saying what the engine warns of in its build (#410, D-4095). Only this release's container
	 * calls it (D-208).
	 *
	 * @since 1.14.0
	 *
	 * @param Closure(): CartWarnings $builds The cart's builds.
	 */
	public function withBuilds( Closure $builds ): self {
		$copy         = clone $this;
		$copy->builds = $builds;
		return $copy;
	}

	/**
	 * Attach hooks.
	 *
	 * @since 0.5.0
	 */
	public function register(): void {
		// includes/wc-template-functions.php:4591 and src/StoreApi/Schemas/V1/CartItemSchema.php:174.
		add_filter( 'woocommerce_get_item_data', array( $this, 'data' ), 10, 2 );
		// templates/cart/cart.php:65, :68, :166 and :73; templates/checkout/review-order.php:46 and :55.
		add_filter( 'woocommerce_cart_item_name', array( $this, 'name' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_class', array( $this, 'row' ), 10, 2 );
		// The classic mini-cart widget: templates/cart/mini-cart.php:56 and :26.
		add_filter( 'woocommerce_mini_cart_item_class', array( $this, 'row' ), 10, 2 );
		add_action( 'woocommerce_before_mini_cart', array( $this, 'widget' ), 10, 0 );
		add_filter( 'woocommerce_cart_item_quantity', array( $this, 'quantity' ), 10, 3 );
		add_filter( 'woocommerce_cart_item_remove_link', array( $this, 'remove' ), 10, 2 );
		// templates/cart/cart.php:96 and :114; templates/checkout/review-order.php:52.
		add_filter( 'woocommerce_cart_item_price', array( $this, 'price' ), 10, 2 );
		add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'price' ), 10, 2 );
		// WooCommerce fires this as it loads, which may be before or after the plugin's hooks are attached.
		if ( did_action( 'woocommerce_blocks_loaded' ) > 0 ) {
			$this->extend();
		} else {
			add_action( 'woocommerce_blocks_loaded', array( $this, 'extend' ), 10, 0 );
		}
		// WooCommerce 11.3.0, src/StoreApi/Schemas/V1/CartItemSchema.php:132: a Store API cart item's parent line. A
		// filter nobody applies costs nothing on 11.2.
		add_filter( 'woocommerce_store_api_cart_item_parent_item_key', array( $this, 'parent' ), 10, 2 );
		// Only where the cart holds a build: the styles go in the page with a cart, and the script comes with the
		// Cart or Checkout block alone, whose own script waits for it (D-010, D-132, D-173). WooCommerce 11.3.0,
		// src/Blocks/Integrations/IntegrationRegistry.php:51, fires these as it registers each block.
		add_action( 'woocommerce_blocks_cart_block_registration', array( $this, 'integrate' ), 10, 1 );
		add_action( 'woocommerce_blocks_checkout_block_registration', array( $this, 'integrate' ), 10, 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'lines' ), 1, 0 );
		add_action( 'wp_enqueue_scripts', array( $this, 'classic' ), 10, 0 );
		add_filter( 'render_block_woocommerce/mini-cart', array( $this, 'styled' ), 10, 1 );
		add_filter( 'render_block_woocommerce/cart', array( $this, 'scripted' ), 10, 1 );
		add_filter( 'render_block_woocommerce/checkout', array( $this, 'scripted' ), 10, 1 );
	}

	/**
	 * The Cart or Checkout block is being registered: `CartAssets::integrate()`.
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $registry WooCommerce's IntegrationRegistry for the block.
	 */
	public function integrate( mixed $registry ): void {
		( new CartAssets() )->integrate( $registry );
	}

	/**
	 * The blocks' script, where the cart holds a build: `CartAssets::lines()`.
	 *
	 * @since 0.6.0
	 */
	public function lines(): void {
		( new CartAssets() )->lines();
	}

	/**
	 * A classic cart or checkout page: the styles.
	 *
	 * @since 0.5.0
	 */
	public function classic(): void {
		( new CartAssets() )->shown( is_cart() || is_checkout() );
	}

	/**
	 * The classic mini-cart widget is on the page: the styles, printed with the footer's.
	 *
	 * @since 0.5.0
	 */
	public function widget(): void {
		( new CartAssets() )->shown();
	}

	/**
	 * The Mini-Cart is on the page: the styles.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $html The block, which is given back as it came.
	 */
	public function styled( mixed $html ): mixed {
		( new CartAssets() )->shown();
		return $html;
	}

	/**
	 * The Cart or Checkout block is on the page: the styles. Its script brings the plugin's (D-173).
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $html The block, which is given back as it came.
	 */
	public function scripted( mixed $html ): mixed {
		( new CartAssets() )->shown();
		return $html;
	}

	/**
	 * The styles that group a build in the carts, in the page once: `CartAssets::styles()`.
	 *
	 * @since 0.6.0
	 * @api 1.15.0's container lists it (`tests/Fixtures/previous-release/services.json`, PreviousContainerTest), so a
	 *      request that began on 1.15.0 may call it (D-208); `CartAssets::styles()` is its home. Nothing of this release
	 *      calls it, and it goes in 1.17.0 if 1.16.0's list no longer names it (D-3686).
	 * @deprecated 1.7.0 Use `CartAssets::styles()`.
	 */
	public static function styles(): void {
		CartAssets::styles();
	}

	/**
	 * A line's item data, with what it is of a build: `ItemData::data()`.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $data The line's data so far.
	 * @param mixed $item The cart item.
	 */
	public function data( mixed $data, mixed $item = null ): mixed {
		return ( new ItemData( $this->line(), new KitLineData( $this->kits, $this->address, $this->builds ) ) )->data( $data, $item );
	}

	/**
	 * A kit's price and subtotal in a classic cart and checkout: `ClassicLines::price()`.
	 *
	 * @since 0.6.0
	 *
	 * @param mixed $html The price.
	 * @param mixed $item The cart item.
	 */
	public function price( mixed $html, mixed $item = null ): mixed {
		return ( new ClassicLines( $this->line() ) )->price( $html, $item );
	}

	/**
	 * A part's name in a classic cart: `ClassicLines::name()`.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $name The line's name, which may be a link.
	 * @param mixed $item The cart item.
	 */
	public function name( mixed $name, mixed $item = null ): mixed {
		return ( new ClassicLines( $this->line() ) )->name( $name, $item );
	}

	/**
	 * A Store API cart item's parent line: `CartLineExtension::parent()`.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $key  The parent's cart key so far.
	 * @param mixed $item The cart item.
	 */
	public function parent( mixed $key, mixed $item = null ): mixed {
		return CartLineExtension::parent( $key, $item );
	}

	/**
	 * A line's row in a classic cart and the classic mini-cart widget: `ClassicLines::row()`.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $classes The row's classes.
	 * @param mixed $item    The cart item.
	 */
	public function row( mixed $classes, mixed $item = null ): mixed {
		return ( new ClassicLines( $this->line() ) )->row( $classes, $item );
	}

	/**
	 * A part's quantity in a classic cart: `ClassicLines::quantity()`.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $field The quantity field.
	 * @param mixed $key   The line's cart key.
	 * @param mixed $item  The cart item.
	 */
	public function quantity( mixed $field, mixed $key = '', mixed $item = null ): mixed {
		unset( $key );
		return ( new ClassicLines( $this->line() ) )->quantity( $field, $item );
	}

	/**
	 * A part's remove link in a classic cart: `ClassicLines::remove()`.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $link The link.
	 * @param mixed $key  The line's cart key.
	 */
	public function remove( mixed $link, mixed $key = '' ): mixed {
		return ( new ClassicLines( $this->line() ) )->remove( $link, $key );
	}

	/**
	 * Give the Store API's cart items the build's keys, under the plugin's namespace: `CartLineExtension::extend()`.
	 *
	 * @since 0.5.0
	 */
	public function extend(): void {
		CartLineExtension::extend( array( $this, 'extension' ) );
	}

	/**
	 * What the Store API says of a line under the plugin's namespace: `CartLineExtension::extension()`.
	 *
	 * @since 0.5.0
	 *
	 * @param mixed $item The cart item.
	 * @return array{role: string, build: string, parent: string, slot: string, name: string, removed: string}
	 */
	public function extension( mixed $item = null ): array {
		return ( new CartLineExtension( $this->line() ) )->extension( $item );
	}

	/**
	 * The schema of what `extension()` gives: `CartLineExtension::schema()`.
	 *
	 * @since 0.5.0
	 * @api 1.15.0's container lists it (`tests/Fixtures/previous-release/services.json`, PreviousContainerTest), so a
	 *      request that began on 1.15.0 may call it (D-208); `CartLineExtension::schema()` is its home. Nothing of this
	 *      release calls it, and it goes in 1.17.0 if 1.16.0's list no longer names it (D-3686).
	 *
	 * @deprecated 1.7.0 Use `CartLineExtension::schema()`.
	 *
	 * @return array<string, array{description: string, type: string, context: list<string>, readonly: bool}>
	 */
	public static function schema(): array {
		return CartLineExtension::schema();
	}

	/**
	 * What a line is of a build, read with the shop's kits.
	 */
	private function line(): BuildLine {
		return new BuildLine( $this->kits );
	}
}
