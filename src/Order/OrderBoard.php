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
	 * The board's rules, which the Build box and the ticket share: the layers placed as the builder's are, on a board
	 * of a fixed height whose width follows the build's own shape. It is drawn left to right in any language, so the
	 * wheels stay where they are on a right-to-left screen (D-203).
	 *
	 * @api 1.8.0's Build box and ticket page read it (tests/Fixtures/previous-release/reaches.json), in a request begun
	 *      before the update; from 1.9.0 the plugin prints `Support\Sheets::BOARD_LAYER` and `ORDER_BOARD`, from the stylesheets (COH-D-10,
	 *      D-2368). Remove it in 1.10.0.
	 *
	 * @since 0.8.0
	 * @deprecated 1.9.0 Use the stylesheets `Support\Sheets::BOARD_LAYER` and `ORDER_BOARD` name.
	 */
	public const string STYLES = '.cbuild-order__board{position:relative;display:block;block-size:16rem;aspect-ratio:var(--cbuild-board-ratio,1 / 4)}.cbuild-order__layer{position:absolute;inset-block-start:var(--cbuild-layer-y);inset-inline-start:var(--cbuild-layer-x);inline-size:var(--cbuild-layer-width);block-size:var(--cbuild-layer-height)}.cbuild-order__image{display:block;inline-size:100%;block-size:100%;object-fit:contain}';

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
