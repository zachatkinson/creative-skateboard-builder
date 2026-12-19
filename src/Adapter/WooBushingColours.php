<?php
/**
 * A truck's bushings' colour, from its specs' meta.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Scene\Bushings;
use CreativeBranding\SkateboardBuilder\Domain\Spec\StoredSpecs;
use CreativeBranding\SkateboardBuilder\Port\BushingColours;
use CreativeBranding\SkateboardBuilder\Support\PartSpecsMeta;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads `bushing_colour` from the part's `_cbuild_specs`, and from its product's where a variation names none, as
 * `FieldSpecSource` reads the specs the rules read; the domain shades it (D-2011). WooCommerce's own cache holds the
 * product, which the state answer has already loaded.
 *
 * @since 1.8.0
 */
final class WooBushingColours implements BushingColours {

	/**
	 * The scene's bushings for a truck part.
	 *
	 * @since 1.8.0
	 *
	 * @param int $part The part's product or variation ID.
	 * @return array{color: string|null}
	 */
	public function of( int $part ): array {
		$product = wc_get_product( $part );
		if ( ! $product instanceof WC_Product ) {
			return Bushings::of( array() );
		}
		$parent = 0 === $product->get_parent_id() ? null : wc_get_product( $product->get_parent_id() );
		return Bushings::of( StoredSpecs::fields( PartSpecsMeta::stored( $product ) ), $parent instanceof WC_Product ? StoredSpecs::fields( PartSpecsMeta::stored( $parent ) ) : array() );
	}
}
