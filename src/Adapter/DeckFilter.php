<?php
/**
 * The decks that take a shopper's graphic, as WooCommerce's product query asks for them.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A deck takes a graphic where its box is ticked, in any status but the bin and an unsaved draft: a draft or private
 * deck is still the shop's. `WooShopStanding::decks()` counts them and `WooGraphicsUsed` asks whether there is one,
 * each with a filter it wrote out (the 1.14.0 audit's SRV-2, D-4162); both read it here.
 *
 * @since 1.14.0
 */
final class DeckFilter {

	/**
	 * The filter, for `wc_get_products()`, to which each caller adds its limit and what it returns.
	 *
	 * @since 1.14.0
	 *
	 * @return array{status: list<string>, meta_key: string, meta_value: string, meta_compare: string}
	 */
	public static function query(): array {
		return array(
			'status'       => array_values( array_diff( array_keys( get_post_stati() ), array( 'trash', 'auto-draft' ) ) ),
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- On the Overview, the settings screen and in Site Health alone, a count or one row.
			'meta_key'     => GraphicKeys::DECK,
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As the key.
			'meta_value'   => TakesGraphic::YES,
			'meta_compare' => '=',
		);
	}
}
