<?php
/**
 * The shopper's own graphic a cart line's build carries on its deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use CreativeBranding\SkateboardBuilder\Support\ShopCart;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The graphic's token where a cart line shows a build with the shopper's own graphic (#288, D-2815): the deck's line
 * carries it (D-2205), and the kit's line shows the build its deck's line is part of. `LinePicture` then draws the
 * graphic, never the stock deck.
 *
 * @since 1.10.0
 */
final class CartGraphic {

	/**
	 * The token of the graphic the line's build carries, or null: the deck's line's own, or for a kit's line, its deck
	 * line's.
	 *
	 * @since 1.10.0
	 *
	 * @param mixed $line The cart line.
	 */
	public static function token( mixed $line ): ?string {
		if ( ! is_array( $line ) ) {
			return null;
		}
		$own = GraphicLine::read( $line[ GraphicLineKeys::CART ] ?? null );
		if ( null !== $own || null === LineRoles::build( $line ) ) {
			return $own?->token;
		}
		foreach ( Cast::strings( $line[ Options::CART_CHILDREN ] ?? null ) as $child ) {
			$part = GraphicLine::read( ShopCart::item( $child )[ GraphicLineKeys::CART ] ?? null );
			if ( null !== $part ) {
				return $part->token;
			}
		}
		return null;
	}
}
