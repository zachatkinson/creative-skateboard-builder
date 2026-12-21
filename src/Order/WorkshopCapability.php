<?php
/**
 * Whether the current user may use the workshop's screens.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The capability the workshop's screens ask: the orders list's Assembly column and bulk print, and the ticket page the
 * print opens, which asks again. WooCommerce gives `edit_shop_orders` to whoever may edit orders. It is written out
 * once here, not held in a constant, as Plugin Check reads the capability a call names (D-2346), as
 * `Support\StaffCapability` writes the shop manager's (the 1.13.0 audit's W4-6, D-3916).
 *
 * @since 1.13.0
 */
final class WorkshopCapability {

	/**
	 * Whether the current user may edit the shop's orders.
	 *
	 * @since 1.13.0
	 */
	public static function held(): bool {
		return current_user_can( 'edit_shop_orders' );
	}
}
