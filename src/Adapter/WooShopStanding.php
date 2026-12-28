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
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\SetupKeys;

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
				'limit'    => 1,
				'paginate' => true,
				'return'   => 'ids',
			) + DeckFilter::query()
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
		$shop = OptionShopDefaults::stored();
		$list = array();
		foreach ( SetUpKits::of() as $kit => $found ) {
			$differs = OwnDifferences::of( $shop, $found['settings'] );
			if ( array() !== $differs ) {
				$list[ $kit ] = array(
					'name'    => $found['name'],
					'edit'    => $found['edit'],
					'differs' => $differs,
				);
			}
		}
		return $list;
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 */
	public function hidden(): bool {
		return '1' === get_option( SetupKeys::HIDDEN );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.14.0
	 *
	 * @param bool $hidden Whether it is hidden.
	 */
	public function hide( bool $hidden ): void {
		if ( $hidden ) {
			update_option( SetupKeys::HIDDEN, '1', false );
			return;
		}
		delete_option( SetupKeys::HIDDEN );
	}
}
