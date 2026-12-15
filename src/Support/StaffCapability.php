<?php
/**
 * Whether the current user is the shop's staff.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The capability the plugin asks of the shop's staff: WooCommerce's shop manager's, asked here alone, where every layer
 * may reach it (the 1.10.0 audit's ALL-G-7). It is written out, not held in a constant, as Plugin Check reads the
 * capability a call names (D-2346). `Admin\Capability::held()` asks it.
 *
 * @since 1.11.0
 */
final class StaffCapability {

	/**
	 * Whether the current user may manage the shop.
	 *
	 * @since 1.11.0
	 */
	public static function held(): bool {
		return current_user_can( 'manage_woocommerce' );
	}
}
