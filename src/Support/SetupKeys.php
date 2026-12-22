<?php
/**
 * The names the Overview's setup list goes by.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4072): the option that says the shop hid "Set up the builder". A class of its own, as no class the previous
 * release shipped takes a new constant (D-1351). `Options::names()` names it, so `uninstall.php` loads it below the PHP
 * floor, and its constant carries no type (gate 39).
 *
 * @since 1.14.0
 */
final class SetupKeys {

	/**
	 * `'1'` once the shop hid the list; gone when it shows it again. Per site, not per user: setting the builder up is
	 * the shop's, as WooCommerce's own task list is hidden for the site (D-4072). Not autoloaded.
	 *
	 * @since 1.14.0
	 */
	public const HIDDEN = 'cbuild_setup_hidden';
}
