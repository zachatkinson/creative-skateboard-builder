<?php
/**
 * Writes each kit's switches as its own, so the shop's defaults change no kit saved before them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Install\Migrations;

use CreativeBranding\SkateboardBuilder\Domain\Kit\InvalidDocument;
use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Port\KitMeta;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * From 1.10.0 a kit's switch may follow the shop's default for it (D-2492). Each kit saved before 1.10.0 has its
 * switches written as its own, at the values it reads now, "Your own graphic" off where it left it out (D-2495), with
 * an empty list of the switches that follow the shop, so no shop's builder changes on the update. A kit with no slots
 * stored has never been set up, and stays new: its Build tab starts it on the shop's defaults (D-476). A kit already
 * saved by 1.10.0, which has the list, and one whose settings 1.9.0 refuses, are left as they are. Run again, it finds
 * nothing to write. 1.9.0 passes the list over and reads the values as before, so a rollback changes no kit.
 *
 * @since 1.10.0
 */
final class KitSwitchesMigration implements Migration {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param KitMeta $meta The kits' IDs and their documents as stored.
	 */
	public function __construct( private KitMeta $meta ) {}

	/**
	 * The key.
	 *
	 * @since 1.10.0
	 */
	public function key(): string {
		return 'kit_switches_1';
	}

	/**
	 * Write the switches of every kit: a shop has a few kits, one batch (`WooKits::MAX_KITS`).
	 *
	 * @since 1.10.0
	 *
	 * @param Cursor $cursor Ignored: one batch.
	 */
	public function run( Cursor $cursor ): Cursor {
		unset( $cursor );
		foreach ( $this->meta->ids() as $kit ) {
			$settings = $this->meta->read( $kit, Options::META_KIT_SETTINGS );
			if ( null === $this->meta->read( $kit, Options::META_KIT_SLOTS ) || isset( $settings[ ShopSwitches::FOLLOWS ] ) ) {
				continue;
			}
			try {
				$owned = ShopSwitches::owned( $settings );
			} catch ( InvalidDocument ) {
				continue;
			}
			/** The document's keys are its own, and the switches' are strings. @var array<string, mixed> $owned */
			$this->meta->write( $kit, Options::META_KIT_SETTINGS, $owned );
		}
		return Cursor::done();
	}
}
