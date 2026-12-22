<?php
/**
 * The part an add to the cart names.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce's add-to-cart hooks and its cart's items hand a product's ID and a variation's, 0 where none is chosen:
 * the part added is the variation where there is one, else the product. The cart's hooks and answers and `WooCart`
 * each wrote it (the 1.13.0 release audit's SRV-6, D-3872). A class of its own, as no class the previous release shipped
 * takes a new static method (D-1351).
 *
 * @since 1.13.0
 */
final class AddedPart {

	/**
	 * The part's ID: the variation's where one is chosen, else the product's.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $product   The product's ID.
	 * @param mixed $variation The variation's ID, or 0.
	 */
	public static function of( mixed $product, mixed $variation ): int {
		$chosen = Cast::int( $variation );
		return $chosen > 0 ? $chosen : Cast::int( $product );
	}
}
