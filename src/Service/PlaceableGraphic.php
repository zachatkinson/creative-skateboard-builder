<?php
/**
 * A graphic the shopper asking may place, cart and order: their own.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\GraphicOwners;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Who may put a graphic on a deck. `OwnGraphics::find()` lets staff with `manage_woocommerce` read any graphic (D-2104,
 * D-2832); reading is not placing. A graphic is placed, carted and ordered only by the shopper who uploaded it, so a
 * customer's upload never reaches staff's own order and is never kept from its owner's Delete by an order that is not
 * theirs (the 1.13.0 release audit's SEC-3, D-3900). A class of its own, as `OwnGraphics` is 1.9.0's (D-1351, D-1352).
 *
 * @since 1.13.0
 */
final class PlaceableGraphic {

	/**
	 * Constructor.
	 *
	 * @since 1.13.0
	 *
	 * @param GraphicStore  $store  The records.
	 * @param GraphicOwners $owners Who is asking.
	 */
	public function __construct( private GraphicStore $store, private GraphicOwners $owners ) {}

	/**
	 * The graphic a token names, where the shopper asking uploaded it; null for anyone else, staff included, and for a
	 * token that names none.
	 *
	 * @since 1.13.0
	 *
	 * @param string $token Its token.
	 */
	public function of( string $token ): ?Graphic {
		$graphic = GraphicToken::is( $token ) ? $this->store->find( $token ) : null;
		return null !== $graphic && $graphic->owner === $this->owners->current( false )?->key ? $graphic : null;
	}
}
