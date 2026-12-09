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
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\TakesGraphic;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The kit's switch from its settings document, on a kit a visitor may see, and the deck's box through `TakesGraphic`,
 * its one reader (D-2111).
 *
 * @since 1.9.0
 */
final class WooGraphicDecks implements GraphicDecks {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param Kits $kits Which kits a visitor may see.
	 */
	public function __construct( private Kits $kits ) {}

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.9.0
	 *
	 * @param int $kit The kit product's ID.
	 */
	public function offered( int $kit ): bool {
		// A kit a visitor can't see, a draft, private or behind a password, offers nothing, as the state route answers
		// it (SEC-6, D-2282): one rule, `Kits::isPublic()`.
		if ( ! $this->kits->isPublic( $kit ) ) {
			return false;
		}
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

	/**
	 * Which of these decks take a graphic, each read once through `takes()`. A step's cards are the shelf's, so their
	 * products are already in the object cache: a read for each makes no query, where `Products::load()` would ask
	 * for them all again, one query more than the step's cap allows (D-2451).
	 *
	 * @since 1.9.0
	 *
	 * @param int ...$decks The decks' part IDs.
	 * @return list<int>
	 */
	public function taking( int ...$decks ): array {
		return array_values( array_filter( $decks, $this->takes( ... ) ) );
	}
}
