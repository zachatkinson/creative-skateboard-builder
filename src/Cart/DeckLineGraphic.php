<?php
/**
 * The shopper's own graphic a kit's cart line carries on its deck's line.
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
 * The deck's line carries the graphic (D-2205), and a kit's line names its parts' lines as its children: this reads the
 * first child that carries one, for `CartGraphic`'s picture and `CartBuildArts`' Edit build alike (the 1.13.0 audit's
 * W4-9, D-3955).
 *
 * @since 1.13.0
 */
final class DeckLineGraphic {

	/**
	 * The graphic on one of a kit line's children, with where it is placed, or null.
	 *
	 * @since 1.13.0
	 *
	 * @param array<array-key, mixed> $line The kit's line.
	 */
	public static function of( array $line ): ?GraphicLine {
		foreach ( Cast::strings( $line[ Options::CART_CHILDREN ] ?? null ) as $child ) {
			$found = GraphicLine::read( ShopCart::item( $child )[ GraphicLineKeys::CART ] ?? null );
			if ( null !== $found ) {
				return $found;
			}
		}
		return null;
	}
}
