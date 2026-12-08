<?php
/**
 * Who may use the builder's admin.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The capability the builder's screens, the Build tab and the admin's forms ask: WooCommerce's shop manager's. Each
 * asked it by name (the 1.9.0 release audit's COH-B-6, D-2346). Written out, not held in a constant, as Plugin Check
 * reads the capability a call names. The menu's `add_submenu_page()` names it too, for the same reason.
 *
 * @since 1.9.0
 */
final class Capability {

	/**
	 * Whether the current user may use the builder's admin.
	 *
	 * @since 1.9.0
	 */
	public static function held(): bool {
		return current_user_can( 'manage_woocommerce' );
	}
}
