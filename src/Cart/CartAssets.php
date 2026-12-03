<?php
/**
 * The carts' styles and the Cart and Checkout blocks' script.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Admin\Form\BuiltScript;
use Automattic\WooCommerce\Blocks\Integrations\IntegrationRegistry;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Puts what groups a build in the carts in the page, and only where the cart holds one: the styles in the page with
 * any cart, and the script with the Cart or Checkout block alone, whose own script waits for it (D-010, D-132, D-173;
 * the 1.6.0 audit's S4-4, D-1217).
 *
 * @since 1.7.0 From 0.5.0 to 1.6.0, in `ShowHooks`.
 */
final class CartAssets {

	/**
	 * The handle of the carts' styles and of the Cart and Checkout blocks' script, and where the script is built.
	 *
	 * @since 1.7.0 From 0.5.0, `ShowHooks::HANDLE`.
	 */
	public const HANDLE = 'cbuild-cart';
	private const BUILT = 'build/cart/lines';

	/**
	 * A build's parts, indented under its kit's line, on whichever side the language starts. The Cart and Checkout
	 * blocks and a classic cart give a part's row the class; the Mini-Cart runs no line filter, so there the class
	 * is on the part's item data. The indent is a clear border, which adds to whatever padding the theme gives the
	 * cell where a padding of the plugin's would replace it. They go in the page: the Mini-Cart is in many a shop's
	 * header, and a file would be one more request on every page (spec: Performance, nothing loads on pages without
	 * a builder).
	 */
	private const STYLES = '.wc-block-cart-items__row.cbuild-part>:first-child,.wc-block-cart-items__row:has(.cbuild-part)>:first-child,.woocommerce-cart-form__cart-item.cbuild-part>.product-name,.woocommerce-checkout-review-order-table .cbuild-part>.product-name,.woocommerce-mini-cart-item.cbuild-part{border-inline-start:1.5em solid transparent}'
		// A kit's line says its amount after "Assembly", so its bare price goes (Cowork's review, should-fix 3); a kit that
		// never assembles says nothing of it, and its row is known by Edit build (#204).
		. 'table.wc-block-cart-items .wc-block-cart-items__row:has(.cbuild-assembly,.cbuild-edit) .wc-block-cart-item__prices,table.wc-block-cart-items .wc-block-cart-items__row:has(.cbuild-assembly,.cbuild-edit) .wc-block-cart-item__total,.wc-block-components-order-summary-item:has(.cbuild-assembly,.cbuild-edit) .wc-block-components-order-summary-item__individual-prices,.wc-block-components-order-summary-item:has(.cbuild-assembly,.cbuild-edit) .wc-block-components-order-summary-item__total-price{display:none}'
		// Where a part's name starts with its slot, "Part of" does not say it again; the Mini-Cart's row, which runs
		// no line filter, has no class and keeps it.
		. '.wc-block-cart-items__row.cbuild-part .cbuild-part__slot,.wc-block-components-order-summary-item.cbuild-part .cbuild-part__slot,.woocommerce-cart-form__cart-item.cbuild-part .cbuild-part__slot,.woocommerce-checkout-review-order-table .cbuild-part .cbuild-part__slot,.woocommerce-mini-cart-item.cbuild-part .cbuild-part__slot{display:none}';

	/**
	 * The Cart or Checkout block is being registered: the script that groups a build becomes a dependency of the
	 * block's own (D-173).
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $registry WooCommerce's IntegrationRegistry for the block.
	 */
	public function integrate( mixed $registry ): void {
		if ( $registry instanceof IntegrationRegistry && ! $registry->is_registered( CartLineExtension::SPACE ) ) {
			$registry->register( new LinesIntegration() );
		}
	}

	/**
	 * Where the cart holds a build, the integration's handle gets the script's file; elsewhere it stays a handle with
	 * none, which prints nothing.
	 *
	 * @since 1.7.0
	 */
	public function lines(): void {
		if ( ! self::holds() ) {
			return;
		}
		$built = BuiltScript::read( self::BUILT, CBUILD_PATH );
		if ( null !== $built && false !== $built['version'] ) {
			wp_deregister_script( self::HANDLE );
			// WordPress's hooks, for the filter on the block's removal notices, and its data, for the notice said instead.
			wp_register_script( self::HANDLE, CBUILD_URL . self::BUILT . '.js', BuiltScript::needs( $built, array( 'wc-blocks-checkout', 'wp-hooks', 'wp-data' ) ), $built['version'], array( 'in_footer' => true ) );
		}
	}

	/**
	 * A classic cart or checkout page, the classic mini-cart widget, the Mini-Cart, or the Cart or Checkout block is
	 * on the page: the styles, where the cart holds a build. The blocks' script brings the plugin's (D-173).
	 *
	 * @since 1.7.0
	 *
	 * @param bool $shown Whether a cart is on the page.
	 */
	public function shown( bool $shown = true ): void {
		if ( $shown && self::holds() ) {
			self::styles();
		}
	}

	/**
	 * Put the styles that group a build in the carts in the page, once. The builder's page asks for them whatever
	 * the cart holds: a build added there without a page load shows in the page's Mini-Cart (D-132, D-158).
	 *
	 * @since 1.7.0 From 0.6.0, `ShowHooks::styles()`.
	 */
	public static function styles(): void {
		if ( ! wp_style_is( self::HANDLE, 'registered' ) ) {
			// A handle with no file: WordPress prints what is added to it and asks for nothing.
			wp_register_style( self::HANDLE, false, array(), CBUILD_VERSION );
			wp_add_inline_style( self::HANDLE, self::STYLES );
		}
		wp_enqueue_style( self::HANDLE );
	}

	/**
	 * Whether the cart holds a build as the page is drawn. A build gets into a cart from the builder's page alone,
	 * so a page drawn for a cart with none needs nothing of the plugin, and gets nothing (spec: Performance,
	 * nothing loads on pages without a builder).
	 */
	private static function holds(): bool {
		foreach ( ShopCart::items() as $item ) {
			if ( null !== LineRoles::build( $item ) ) {
				return true;
			}
		}
		return false;
	}
}
