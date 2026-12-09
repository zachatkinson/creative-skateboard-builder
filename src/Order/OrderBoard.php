<?php
/**
 * The board on the order screen and the ticket.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Support\LayerPlace;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The page's renderer draws a layout in millimetres (Front\PageRenderer); the board on an order shows each layer as
 * a share of itself, with the custom properties the builder's board uses, so one size in the stylesheet keeps every
 * layer to scale (spec: Cart, checkout and orders, Orders; D-195).
 *
 * @since 0.8.0
 */
final class OrderBoard {

	/**
	 * A drawn layout as the templates show it, or null where nothing is drawn.
	 *
	 * @since 0.8.0
	 *
	 * @param array{width: int, height: int, layers: list<array{slot: string, part: int, x: int, y: int, width: int, height: int, image: array{src: string, width: int, height: int, sources: list<array{type: string, srcset: string}>}}>} $board The renderer's board.
	 * @return array{style: string, layers: list<array{slot: string, style: string, src: string, width: int, height: int, sources: list<array{type: string, srcset: string}>}>}|null
	 */
	public static function placed( array $board ): ?array {
		$width  = $board['width'];
		$height = $board['height'];
		if ( $width < 1 || $height < 1 || array() === $board['layers'] ) {
			return null;
		}
		$layers = array();
		foreach ( $board['layers'] as $layer ) {
			$layers[] = array(
				'slot'    => $layer['slot'],
				'style'   => LayerPlace::of( $layer['x'], $layer['y'], $layer['width'], $layer['height'], $width, $height ),
				'src'     => $layer['image']['src'],
				'width'   => $layer['image']['width'],
				'height'  => $layer['image']['height'],
				'sources' => $layer['image']['sources'],
			);
		}
		return array(
			'style'  => LayerPlace::ratio( $width, $height ),
			'layers' => $layers,
		);
	}
}
