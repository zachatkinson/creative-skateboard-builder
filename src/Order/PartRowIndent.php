<?php
/**
 * A part's row on the customer's order, indented under its kit.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Support\Options;
use WC_Order_Item_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A part's row, marked and indented under its kit, on an order's own page and in the emails: one rule, with its side
 * as a parameter (the second pass's ADMIN-1, D-1583).
 *
 * @since 1.7.0 From 0.8.0 to 1.6.0, in `Order\EmailHooks`.
 */
final class PartRowIndent {

	/**
	 * The order page's style handle, the plugin's own, so a theme that dequeues WooCommerce's styles keeps it (D-450).
	 */
	private const string STYLE = 'cbuild-order-page';

	/**
	 * A part's row, marked as under its kit.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $classes The row's classes.
	 * @param mixed $item    The order item.
	 * @return mixed
	 */
	public static function marked( mixed $classes, mixed $item ): mixed {
		if ( is_string( $classes ) && $item instanceof WC_Order_Item_Product && Options::ROLE_PART === $item->get_meta( Options::ORDER_ROLE ) ) {
			return trim( $classes . ' cbuild-order-part' );
		}
		return $classes;
	}

	/**
	 * On an order's own page, in My account and after checkout: the rule, on the plugin's own handle, not
	 * WooCommerce's: Kadence and Storefront dequeue `woocommerce-general` (D-450).
	 *
	 * @since 1.7.0
	 */
	public static function onPage(): void {
		if ( function_exists( 'is_account_page' ) && ( is_account_page() || is_order_received_page() ) ) {
			// A handle with no file: WordPress prints what is added to it and asks for nothing (as the carts' styles).
			wp_register_style( self::STYLE, false, array(), CBUILD_VERSION );
			wp_add_inline_style( self::STYLE, self::rule( 'inline-start' ) );
			wp_enqueue_style( self::STYLE );
		}
	}

	/**
	 * The emails' styles, with the rule. Physical padding: Outlook reads no logical property.
	 *
	 * @since 1.7.0
	 *
	 * @param mixed $css WooCommerce's styles.
	 * @return mixed
	 */
	public static function inEmail( mixed $css ): mixed {
		return is_string( $css ) ? $css . "\n" . self::rule( is_rtl() ? 'right' : 'left' ) . "\n" : $css;
	}

	/**
	 * The one rule, for the page and the emails.
	 *
	 * @param string $side The side the indent is on: `inline-start` on a page, `left` or `right` in an email.
	 */
	private static function rule( string $side ): string {
		return '.cbuild-order-part td:first-child, .cbuild-order-part th:first-child { padding-' . $side . ': 24px; }';
	}
}
