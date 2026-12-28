<?php
/**
 * The Orders list: its screens and its address, with HPOS on or off.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use Automattic\WooCommerce\Utilities\OrderUtil;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 1.14.0 audit's ADM-101 and SRV-7 (D-4140): the workshop's columns, the Overview's view of the graphics to approve
 * and the ticket's back link name the Orders list here, so the three agree when WooCommerce moves it.
 *
 * @since 1.14.0
 */
final class OrdersListAddress {

	/**
	 * The list's screens: HPOS's under WooCommerce's menu and as a bare page (src/Internal/Admin/Orders/ListTable.php:112
	 * in WooCommerce 11.4.0), and the posts list with HPOS off (wp-admin/includes/screen.php:37 in WordPress 7.2).
	 *
	 * @since 1.14.0
	 *
	 * @return list<string>
	 */
	public static function screens(): array {
		return array( 'woocommerce_page_wc-orders', 'admin_page_wc-orders', 'edit-shop_order' );
	}

	/**
	 * The list's address in wp-admin, with HPOS on or off.
	 *
	 * @since 1.14.0
	 */
	public static function url(): string {
		return admin_url( OrderUtil::custom_orders_table_usage_is_enabled() ? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order' );
	}
}
