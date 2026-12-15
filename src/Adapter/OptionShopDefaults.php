<?php
/**
 * The shop's defaults for the kits' switches, in the plugin's settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\ShopSwitches;
use CreativeBranding\SkateboardBuilder\Port\ShopDefaults;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\PluginException;
use CreativeBranding\SkateboardBuilder\Support\Primed;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kept in `cbuild_settings` under `switch_defaults` (docs/SETTINGS.md). A save writes the new defaults into each kit
 * that follows one, at once: a shop has at most `WooKits::MAX_KITS` kits, and every reader already reads the shop's
 * values through `KitDocuments`, so the write is only for a rollback to 1.9.0, which reads the values last written
 * (D-2492, D-2541).
 *
 * @since 1.10.0
 */
final class OptionShopDefaults implements ShopDefaults {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function switches(): ShopSwitches {
		return self::stored();
	}

	/**
	 * The shop's defaults as the option holds them, for an adapter with no container to ask: `KitDocuments`, whose
	 * readers are static. It and `Admin\BuildTab\ShopChoice::shop()`, the Build tab's and the settings page's static
	 * reader, are the two places the option is read as switches; five wrote the line (COH-P's P-4, D-2985).
	 *
	 * @since 1.10.0
	 */
	public static function stored(): ShopSwitches {
		return ShopSwitches::read( get_option( Options::SETTINGS, array() ) );
	}

	/**
	 * {@inheritDoc} Checked against schema/settings.json first, as `OptionShopSettings::save()` checks the rest.
	 *
	 * @since 1.10.0
	 *
	 * @param ShopSwitches $switches The defaults.
	 *
	 * @throws PluginException Where the settings would no longer match the schema.
	 */
	public function save( ShopSwitches $switches ): void {
		StoredSettings::over( array( ShopSwitches::SETTING => $switches->toArray() ) );
		foreach ( self::kits() as $kit ) {
			$product  = wc_get_product( $kit );
			$settings = $product instanceof WC_Product ? KitDocuments::read( $product, Options::META_KIT_SETTINGS ) : null;
			if ( null === $settings || array() === ShopSwitches::follows( $settings ) || ! $product instanceof WC_Product ) {
				continue;
			}
			KitDocuments::write( $product, Options::META_KIT_SETTINGS, $settings );
			$product->save();
		}
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @return array<int, array{name: string, edit: string, own: list<string>}>
	 */
	public function overriding(): array {
		$kits = array();
		foreach ( self::kits() as $kit ) {
			$product = wc_get_product( $kit );
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			$settings = KitDocuments::read( $product, Options::META_KIT_SETTINGS );
			// A kit with no slots stored has never been set up: its Build tab starts it on the shop's defaults (D-476).
			if ( null === KitDocuments::read( $product, Options::META_KIT_SLOTS ) ) {
				continue;
			}
			$own = array_values( array_diff( ShopSwitches::SWITCHES, ShopSwitches::follows( $settings ?? array() ) ) );
			if ( array() !== $own ) {
				$kits[ $kit ] = array(
					'name' => $product->get_name(),
					'edit' => (string) get_edit_post_link( $kit, 'raw' ),
					'own'  => $own,
				);
			}
		}
		return $kits;
	}

	/**
	 * Every kit but those binned, each read with its meta and terms together first, so the list on every view of the
	 * settings and the save ask as many queries for six kits as for two (the 1.11.0 release audit's D-16, D-3567).
	 *
	 * @return list<int>
	 */
	private static function kits(): array {
		$kits = WooKitMeta::live();
		Primed::posts( $kits, true, true );
		return $kits;
	}
}
