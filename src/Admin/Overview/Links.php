<?php
/**
 * Where the Overview's links lead: the Orders list's graphics to approve, the Products list's decks that take a
 * graphic and its kits, the settings and a new product.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Overview;

use CreativeBranding\SkateboardBuilder\Admin\SettingsTab;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\OrdersListAddress;
use CreativeBranding\SkateboardBuilder\Support\ToApproveKeys;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4065, D-4070, D-4112): the addresses the Overview's links and its lists' views lead to, each written here
 * once (the 1.14.0 audit's ADM-103, D-4141). The views themselves are `ListViews`', and Home's task `HomeTask`'s
 * (D-4142).
 *
 * @since 1.14.0
 */
final class Links {

	/**
	 * The Products list's query parameter: `cbuild_takes_graphic=1` lists the decks that take a shopper's graphic.
	 *
	 * @since 1.14.0
	 */
	public const string DECKS = 'cbuild_takes_graphic';

	/**
	 * The Orders list's address, its view of the graphics to approve, with HPOS on or off.
	 *
	 * @since 1.14.0
	 */
	public static function ordersUrl(): string {
		return add_query_arg( ToApproveKeys::PARAM, '1', OrdersListAddress::url() );
	}

	/**
	 * The Products list's address, its decks that take a graphic.
	 *
	 * @since 1.14.0
	 */
	public static function decksUrl(): string {
		return add_query_arg( self::DECKS, '1', self::productsUrl() );
	}

	/**
	 * The Products list's address, its kits.
	 *
	 * @since 1.14.0
	 */
	public static function kitsUrl(): string {
		return add_query_arg( 'product_type', Options::productTypes()[0], self::productsUrl() );
	}

	/**
	 * The Products list's address.
	 *
	 * @since 1.14.0
	 */
	public static function productsUrl(): string {
		return admin_url( 'edit.php?post_type=product' );
	}

	/**
	 * A new product's address.
	 *
	 * @since 1.14.0
	 */
	public static function newProductUrl(): string {
		return admin_url( 'post-new.php?post_type=product' );
	}

	/**
	 * The shop's settings tab for the builder, under WooCommerce > Settings.
	 *
	 * @since 1.14.0
	 */
	public static function settingsUrl(): string {
		return admin_url( 'admin.php?page=wc-settings&tab=' . SettingsTab::ID );
	}
}
