<?php
/**
 * The carts' styles and the Cart and Checkout blocks' script.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use Automattic\WooCommerce\Blocks\Integrations\IntegrationRegistry;
use CreativeBranding\SkateboardBuilder\Admin\Form\BuiltScript;
use CreativeBranding\SkateboardBuilder\Support\Inline;
use CreativeBranding\SkateboardBuilder\Support\Sheets;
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
	public const string HANDLE = 'cbuild-cart';
	private const string BUILT = 'build/cart/lines';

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
			wp_add_inline_style( self::HANDLE, Inline::text( Sheets::CART_LINES ) );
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
