<?php
/**
 * The shop's defaults for the kits' switches.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Where the shop's defaults for the kits' switches are kept (1.10.0, D-2492), and which kits set their own.
 *
 * @since 1.10.0
 */
interface ShopDefaults {

	/**
	 * The shop's defaults, as stored.
	 *
	 * @since 1.10.0
	 */
	public function switches(): ShopSwitches;

	/**
	 * Store the shop's defaults, and write them into each kit that follows them, so a rollback reads what the shop set.
	 *
	 * @since 1.10.0
	 *
	 * @param ShopSwitches $switches The defaults.
	 */
	public function save( ShopSwitches $switches ): void;

	/**
	 * Each kit that sets a switch of its own, by its ID: its name, the address of its Build tab and the switches it sets.
	 *
	 * @since 1.10.0
	 *
	 * @return array<int, array{name: string, edit: string, own: list<string>}>
	 */
	public function overriding(): array;
}
