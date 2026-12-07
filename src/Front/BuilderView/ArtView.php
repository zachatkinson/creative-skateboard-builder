<?php
/**
 * The editor's part of the view.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Outline;
use CreativeBranding\SkateboardBuilder\Rest\RestNamespace;
use CreativeBranding\SkateboardBuilder\Service\PlacedGraphic;
use CreativeBranding\SkateboardBuilder\Words\ArtWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A placed graphic as the editor's template draws it (spec: The editor (A2)): the deck seen nose up in whole
 * micrometres around its middle, the graphic's image where the server placed it, the cut line, the bleed and the safe
 * area as rounded rectangles and the truck holes as dots, and the resolution and safe area in words. The browser draws
 * these numbers and sends the shopper's moves back; it decides nothing.
 *
 * @since 1.9.0
 */
final class ArtView {

	/**
	 * The margin round the bleed in the editor's frame: 1/2 in.
	 *
	 * @since 1.9.0
	 */
	public const int MARGIN = 12700;

	/**
	 * The editor's view of a placed graphic.
	 *
	 * @since 1.9.0
	 *
	 * @param PlacedGraphic $placed The graphic on its deck.
	 * @return array<string, mixed>
	 */
	public static function of( PlacedGraphic $placed ): array {
		$at     = $placed->placed->placement;
		$art    = new ArtSize( $placed->graphic->width, $placed->graphic->height );
		$height = $art->height( $at->width );
		$size   = $placed->size;
		$bleed  = $size->bleed();
		$frame  = array( $bleed->width + 2 * self::MARGIN, $bleed->length + 2 * self::MARGIN );
		return array(
			'shown'      => true,
			'kit'        => $placed->kit,
			'deck'       => $placed->deck,
			'token'      => $placed->graphic->token,
			'src'        => rest_url( RestNamespace::NAME . '/graphics/' . $placed->graphic->token ),
			'at'         => $at->written(),
			'place'      => array(
				'x'      => $at->x,
				'y'      => $at->y,
				'width'  => $at->width,
				'height' => $height,
				'turn'   => $at->turn,
			),
			'pixels'     => array(
				'width'  => $art->width,
				'height' => $art->height,
			),
			'dpi'        => $placed->placed->dpi,
			'band'       => $placed->placed->band->value,
			'orderable'  => $placed->placed->band->orderable(),
			'resolution' => ArtWords::resolution( $placed->placed ),
			'edges'      => array_map( static fn( $edge ): string => $edge->value, $placed->placed->edges ),
			'safe'       => ArtWords::safe( $placed->placed ),
			'box'        => sprintf( '%d %d %d %d', -intdiv( $frame[0], 2 ), -intdiv( $frame[1], 2 ), $frame[0], $frame[1] ),
			'image'      => array(
				'x'         => -intdiv( $at->width, 2 ),
				'y'         => -intdiv( $height, 2 ),
				'width'     => $at->width,
				'height'    => $height,
				'transform' => sprintf( 'translate(%d %d) rotate(%d)', $at->x, $at->y, $at->turn ),
			),
			'guides'     => array(
				'cut'   => self::rect( $size->cut() ),
				'bleed' => self::rect( $bleed ),
				'safe'  => self::rect( $size->safe() ),
				'holes' => array_map(
					static fn( array $hole, int $key ): array => array(
						'key' => $key,
						'cx'  => $hole[0],
						'cy'  => $hole[1],
					),
					$size->holes,
					array_keys( $size->holes )
				),
			),
		);
	}

	/**
	 * An outline as an SVG rectangle round its middle, its ends rounded.
	 *
	 * @param Outline $outline The outline.
	 * @return array{x: int, y: int, width: int, height: int, rx: int}
	 */
	private static function rect( Outline $outline ): array {
		return array(
			'x'      => -intdiv( $outline->width, 2 ),
			'y'      => -intdiv( $outline->length, 2 ),
			'width'  => $outline->width,
			'height' => $outline->length,
			'rx'     => $outline->round(),
		);
	}
}
