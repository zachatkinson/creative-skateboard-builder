<?php
/**
 * Whether the shop offers a shopper's own graphic, from its decks and its graphics.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\GraphicStore;
use CreativeBranding\SkateboardBuilder\Port\GraphicsUsed;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Two reads of one row each, the graphics first: a stored graphic (`GraphicStore::page()`, its first), then a product whose
 * Takes your own graphic box is ticked (`_cbuild_takes_graphic`, through WooCommerce's product query), in any status
 * but the trash and an auto-draft, so a deck being prepared counts (D-2770).
 *
 * @since 1.10.0
 */
final class WooGraphicsUsed implements GraphicsUsed {

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param GraphicStore $store The graphics, read through their one query (`GraphicPosts`).
	 */
	public function __construct( private GraphicStore $store ) {}

	/**
	 * The answer, once read: Site Health's checks and the settings' cards each ask in one request (the lane audit's
	 * minor 8, D-2746). The container builds one adapter a request.
	 *
	 * @var bool|null
	 */
	private ?bool $used = null;

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 */
	public function inUse(): bool {
		$this->used ??= 0 !== $this->store->page( 0, 1 )->read() || self::ticked();
		return $this->used;
	}

	/**
	 * Whether a deck takes a graphic.
	 */
	private static function ticked(): bool {
		$found = wc_get_products(
			array(
				'limit'        => 1,
				'return'       => 'ids',
				'status'       => array_values( array_diff( array_keys( get_post_stati() ), array( 'trash', 'auto-draft' ) ) ),
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- On the settings screen and in Site Health alone, one row.
				'meta_key'     => GraphicKeys::DECK,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- As the key.
				'meta_value'   => TakesGraphic::YES,
				'meta_compare' => '=',
			)
		);
		return is_array( $found ) && array() !== $found;
	}
}
