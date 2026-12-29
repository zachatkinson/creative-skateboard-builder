<?php
/**
 * The kits the shop has set up, with their settings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\Primed;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every kit but those binned, read with its meta and terms together first (the 1.11.0 release audit's D-16, D-3567),
 * and of them the kits set up, each with its name, its edit screen and its settings document. The Overview's kits that
 * differ and the settings' kits that set their own features each wrote this out (the 1.14.0 audit's SRV-3, D-4163).
 *
 * @since 1.14.0
 */
final class SetUpKits {

	/**
	 * Every kit but those binned, primed.
	 *
	 * @since 1.14.0
	 *
	 * @return list<int>
	 */
	public static function live(): array {
		$kits = WooKitMeta::live();
		Primed::posts( $kits, true, true );
		return $kits;
	}

	/**
	 * The kits set up, by ID: a kit with no slots stored has never been set up, and its Build tab starts it on the
	 * shop's defaults (D-476).
	 *
	 * @since 1.14.0
	 *
	 * @return array<int, array{name: string, edit: string, settings: array<string, mixed>|null}>
	 */
	public static function of(): array {
		$found = array();
		foreach ( self::live() as $kit ) {
			$product = wc_get_product( $kit );
			if ( ! $product instanceof WC_Product || null === KitDocuments::read( $product, Options::META_KIT_SLOTS ) ) {
				continue;
			}
			$found[ $kit ] = array(
				'name'     => $product->get_name(),
				'edit'     => (string) get_edit_post_link( $kit, 'raw' ),
				'settings' => KitDocuments::read( $product, Options::META_KIT_SETTINGS ),
			);
		}
		return $found;
	}
}
