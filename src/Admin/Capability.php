<?php
/**
 * Who may use the builder's admin.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

use CreativeBranding\SkateboardBuilder\Support\StaffCapability;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The capability the builder's screens, the Build tab and the admin's forms ask: WooCommerce's shop manager's. Each
 * asked it by name (the 1.9.0 release audit's COH-B-6, D-2346). Since 1.11.0 it asks `Support\StaffCapability`, which
 * every layer may reach and which writes it out, as Plugin Check reads the capability a call names (the 1.10.0 audit's
 * ALL-G-7). The menu's `add_submenu_page()` names it too, for the same reason.
 *
 * @since 1.9.0
 */
final class Capability {

	/**
	 * Whether the current user may use the builder's admin.
	 *
	 * @since 1.9.0
	 * @api 1.12.0's screens call it (tests/Fixtures/previous-release/reaches.json). 1.13.0's ask `StaffCapability`
	 *      itself, so 1.14.0 can remove this forwarder (the 1.13.0 release audit's ADM-13, D-3899).
	 */
	public static function held(): bool {
		return StaffCapability::held();
	}
}
