<?php
/**
 * Whether a cart line is a deck bought alone with the shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Cart;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicLine;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use CreativeBranding\SkateboardBuilder\Support\GraphicLineKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * No new cart key marks a deck bought alone (#374, D-3810): it is a line that carries `cbuild_graphic` and no build's
 * slot. Its quantity is held to one deck (the 1.13.0 audit's SEC-1, D-3873), and a complete with the same graphic takes
 * it over.
 *
 * @since 1.13.0
 */
final class AloneLine {

	/**
	 * The graphic a deck bought alone carries, or null for any other line.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $item The cart item.
	 */
	public static function graphic( mixed $item ): ?GraphicLine {
		$item = Cast::map( $item );
		return isset( $item[ Options::CART_SLOT ] ) ? null : GraphicLine::read( $item[ GraphicLineKeys::CART ] ?? null );
	}
}
