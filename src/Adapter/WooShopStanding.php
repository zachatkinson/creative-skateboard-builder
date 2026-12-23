<?php
/**
 * What the shop's catalogue and settings say of its setup, through WooCommerce's products and the settings option.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\OwnDifferences;
use CreativeBranding\SkateboardBuilder\Port\ShopStanding;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\Primed;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * #391 (D-4071): the decks counted by one query on their meta, as `WooGraphicsUsed` asks whether any is ticked; the
 * kits read with their meta primed first, as `OptionShopDefaults::overriding()` reads them (D-3567).
 *
 * @since 1.14.0
 */
final class WooShopStanding implements ShopStanding {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 */
	public function decks(): int {
		$found = wc_get_products(
			array(
				'limit'        => 1,
				'paginate'     => true,
				'return'       => 'ids',
				'status'       => array_values( array_diff( array_keys( get_post_stati() ), array( 'trash', 'auto-draft' ) ) ),
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- On the Overview alone, a count.
				'meta_key'     => GraphicKeys::DECK,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As the key.
				'meta_value'   => TakesGraphic::YES,
				'meta_compare' => '=',
			)
		);
		return is_object( $found ) && isset( $found->total ) && is_numeric( $found->total ) ? (int) $found->total : 0;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 */
	public function lead(): bool {
		$stored = get_option( Options::SETTINGS, array() );
		return is_array( $stored ) && isset( $stored[ PrintSettings::LEAD_KEY ] );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 *
	 * @return array<int, array{name: string, edit: string, differs: array<string, bool|string>}>
	 */
	public function differing(): array {
		$kits = WooKitMeta::live();
		Primed::posts( $kits, true, true );
		$shop = OptionShopDefaults::stored();
		$list = array();
		foreach ( $kits as $kit ) {
			$product = wc_get_product( $kit );
			// A kit with no slots stored has never been set up: its Build tab starts it on the shop's defaults (D-476).
			if ( ! $product instanceof WC_Product || null === KitDocuments::read( $product, Options::META_KIT_SLOTS ) ) {
				continue;
			}
			$differs = OwnDifferences::of( $shop, KitDocuments::read( $product, Options::META_KIT_SETTINGS ) ?? array() );
			if ( array() !== $differs ) {
				$list[ $kit ] = array(
					'name'    => $product->get_name(),
					'edit'    => (string) get_edit_post_link( $kit, 'raw' ),
					'differs' => $differs,
				);
			}
		}
		return $list;
	}
}
