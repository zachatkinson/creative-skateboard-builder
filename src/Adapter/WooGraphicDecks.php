<?php
/**
 * Where a shopper's own graphic is offered, from the kit and the deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicSwitch;
use CreativeBranding\SkateboardBuilder\Port\GraphicDecks;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kit's switch from its settings document, and the deck's box through `TakesGraphic`, its one reader (D-2111).
 *
 * @since 1.9.0
 */
final class WooGraphicDecks implements GraphicDecks {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param int $kit The kit product's ID.
	 */
	public function offered( int $kit ): bool {
		$product = wc_get_product( $kit );
		$found   = $product instanceof WC_Product ? KitDocuments::read( $product, Options::META_KIT_SETTINGS ) : null;
		return null !== $found && GraphicSwitch::on( $found );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param int $part The deck's part ID.
	 */
	public function takes( int $part ): bool {
		$product = wc_get_product( $part );
		return $product instanceof WC_Product && TakesGraphic::of( $product );
	}
}
