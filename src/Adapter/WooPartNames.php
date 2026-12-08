<?php
/**
 * Parts' names, from WooCommerce.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Port\PartNames;
use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each part's name as WooCommerce gives it, a variation's with its attributes. The parts' posts and their parents'
 * are read in two queries first (`PartPosts`, D-1119); each part's meta is still read on its own, a query a part, which
 * for the few parts a refusal is about is a few (the 1.9.0 audit's ALL-E5).
 *
 * @since 1.7.0
 */
final class WooPartNames implements PartNames {

	/**
	 * The names of these parts, by ID.
	 *
	 * @since 1.7.0
	 *
	 * @param int ...$ids Parts' IDs.
	 * @return array<int, string>
	 */
	public function names( int ...$ids ): array {
		$names = array();
		foreach ( array_keys( PartPosts::of( array_values( $ids ) ) ) as $id ) {
			$product = wc_get_product( $id );
			if ( $product instanceof WC_Product ) {
				$names[ $id ] = $product->get_name();
			}
		}
		return $names;
	}
}
