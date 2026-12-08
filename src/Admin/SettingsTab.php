<?php
/**
 * The Builder tab's ID in WooCommerce's settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The page registers the tab under its ID, and the hooks load the tab's script where the screen shows that ID; each
 * wrote it (the 1.9.0 release audit's COH-B2-10, D-2339). A class of its own, as `SettingsPage` shipped in 0.3.0 and
 * takes no new constant (D-1612), and the hooks must not build the page on every screen to ask it.
 *
 * @since 1.9.0
 */
final class SettingsTab {

	/**
	 * The tab's ID: `wc-settings&tab=cbuild`.
	 *
	 * @since 1.9.0
	 */
	public const string ID = 'cbuild';
}
