<?php
/**
 * Whether a deck takes a shopper's own graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Support;

use WC_Product;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one reader of a deck's Part spec "Takes your own graphic" (spec: Your own graphic; D-2111): its product's box,
 * for a variation its parent's. Off unless ticked. The builder offers an upload only where this and the kit's switch
 * (`GraphicSwitch`) are both on.
 *
 * @since 1.9.0
 */
final class TakesGraphic {

	/**
	 * The value a ticked box is stored as.
	 *
	 * @since 1.9.0
	 */
	public const string YES = 'yes';

	/**
	 * Whether the product, or a variation's parent, takes one.
	 *
	 * @since 1.9.0
	 *
	 * @param WC_Product $product The product or variation.
	 */
	public static function of( WC_Product $product ): bool {
		$owner = $product->is_type( 'variation' ) ? wc_get_product( $product->get_parent_id() ) : $product;
		return $owner instanceof WC_Product && self::YES === $owner->get_meta( GraphicKeys::DECK, true );
	}
}
