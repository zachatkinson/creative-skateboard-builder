<?php
/**
 * The editor's part of the view.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\ArtSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Covering;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\FitAdvice;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Outline;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PlacedArt;
use CreativeBranding\SkateboardBuilder\Service\PlacedGraphic;
use CreativeBranding\SkateboardBuilder\Support\LayerPlace;
use CreativeBranding\SkateboardBuilder\Words\ArtWords;
use CreativeBranding\SkateboardBuilder\Words\BareWords;
use CreativeBranding\SkateboardBuilder\Words\ListWords;
use CreativeBranding\SkateboardBuilder\Words\PlaceWords;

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
			'shown'     => true,
			'kit'       => $placed->kit,
			'deck'      => $placed->deck,
			'token'     => $placed->graphic->token,
			'src'       => self::shown( $placed->graphic->token ),
			'at'        => $at->written(),
			'place'     => array(
				'x'      => $at->x,
				'y'      => $at->y,
				'width'  => $at->width,
				'height' => $height,
				'turn'   => $at->turn,
			),
			'pixels'    => array(
				'width'  => $art->width,
				'height' => $art->height,
			),
			'dpi'       => $placed->placed->dpi,
			'band'      => $placed->placed->band->value,
			'orderable' => $placed->placed->band->orderable(),
		) + self::said( $placed, $art ) + array(
			'box'    => sprintf( '%d %d %d %d', -intdiv( $frame[0], 2 ), -intdiv( $frame[1], 2 ), $frame[0], $frame[1] ),
			'image'  => array(
				'x'         => -intdiv( $at->width, 2 ),
				'y'         => -intdiv( $height, 2 ),
				'width'     => $at->width,
				'height'    => $height,
				'transform' => sprintf( 'translate(%d %d) rotate(%d)', $at->x, $at->y, $at->turn ),
			),
			'styles' => self::styles( $frame, $size, $at->x, $at->y, $at->width, $height, $at->turn ),
			'guides' => array(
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
	 * What the editor says of a placed graphic: its resolution and the advice that would help, and of the deck's edges,
	 * those past the safe area, those it may be cut off at and those it leaves bare; and from 1.11.0 what the editor says
	 * aloud once a move is placed, those sentences put together here, not by the script (the 1.11.0 release audit's U-1,
	 * D-3545), from 1.14.0 after where the graphic now sits (#411, D-4101).
	 *
	 * @param PlacedGraphic $placed The graphic on its deck.
	 * @param ArtSize       $art    Its size.
	 * @return array{resolution: string, edges: list<string>, safe: string, bare: string, spoken: string}
	 */
	private static function said( PlacedGraphic $placed, ArtSize $art ): array {
		$at    = $placed->placed->placement;
		$bare  = Covering::bare( $placed->size, $art, $at );
		$words = array(
			// From 1.14.0 where it is, first, so each placement changes what is said and is said once (#411, D-4101).
			'place'      => PlaceWords::of( $at, $placed->size, $art ),
			// Fit to deck named only where it makes the graphic smaller, and so sharper (D-3297), by the rule the review's
			// summary asks too (#364, D-3710).
			'resolution' => ArtWords::resolution( $placed->placed, FitAdvice::sharpens( $placed->size, $art, $at ) ),
			// The safe area's edges it covers: at one it leaves bare, the blank is said alone (D-3298).
			'safe'       => ArtWords::safe( new PlacedArt( $at, $placed->placed->dpi, $placed->placed->band, Covering::cutOff( $placed->placed->edges, $bare ) ) ),
			// From 1.11.0, the edges the graphic leaves bare, which the covering rule may now leave (#343, D-3181).
			'bare'       => BareWords::of( $bare ),
		);
		return array(
			'resolution' => $words['resolution'],
			'edges'      => array_map( static fn( $edge ): string => $edge->value, $placed->placed->edges ),
			'safe'       => $words['safe'],
			'bare'       => $words['bare'],
			'spoken'     => self::spoken( $words ),
		);
	}

	/**
	 * The sentences said, those not empty, put together as the shop's language puts sentences together (U-1, D-3545).
	 *
	 * @param array<string, string> $words The sentences, by field.
	 */
	private static function spoken( array $words ): string {
		$said = array();
		foreach ( $words as $sentence ) {
			if ( '' !== $sentence ) {
				$said[] = $sentence;
			}
		}
		return ListWords::sentencesOf( $said );
	}

	/**
	 * The address a graphic is shown from: its display copy, at about the size shown, wherever the builder shows it, the
	 * layer, the 3D underside and the editor; the print file is for print (PERF-3, D-2297).
	 *
	 * @since 1.9.0
	 *
	 * @param string $token The graphic's token.
	 */
	private static function shown( string $token ): string {
		return GraphicShown::address( $token );
	}

	/**
	 * The editor's view with no graphic placed: the same fields, empty, so the template binds the same paths.
	 *
	 * @since 1.9.0
	 *
	 * @return array<string, mixed>
	 */
	public static function none(): array {
		// The placement's box and turn, and the image's box and transform: the guides' rectangle without its rx.
		$box  = array(
			'x'      => 0,
			'y'      => 0,
			'width'  => 0,
			'height' => 0,
		);
		$rect = $box + array( 'rx' => 0 );
		return array(
			'shown'      => false,
			'kit'        => 0,
			'deck'       => 0,
			'token'      => '',
			'src'        => '',
			'at'         => '',
			'place'      => $box + array( 'turn' => 0 ),
			'pixels'     => array(
				'width'  => 0,
				'height' => 0,
			),
			'dpi'        => 0,
			'band'       => '',
			'orderable'  => false,
			'resolution' => '',
			'edges'      => array(),
			'safe'       => '',
			'bare'       => '',
			'spoken'     => '',
			'box'        => '0 0 0 0',
			'image'      => $box + array( 'transform' => '' ),
			'styles'     => array(
				'frame'   => '',
				'outside' => '',
				'bleed'   => '',
				'art'     => '',
				'cut'     => '',
				'safe'    => '',
				'deck'    => '',
				'shape'   => '',
				'holes'   => array(),
			),
			'guides'     => array(
				'cut'   => $rect,
				'bleed' => $rect,
				'safe'  => $rect,
				'holes' => array(),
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

	/**
	 * The editor's pieces as styles, which the template binds to its elements: the Interactivity API draws no SVG on
	 * the server, so the deck is boxes placed in percentages of its frame, the bleed clipping the graphic, each
	 * outline's ends rounded by half its width (D-2154); and the graphic on the deck's box, for the picture (D-2162).
	 *
	 * @param array{int, int} $frame  The frame's width and length.
	 * @param DeckSize        $size   The deck.
	 * @param int             $x      The graphic's middle, across.
	 * @param int             $y      Its middle, along.
	 * @param int             $width  Its printed width.
	 * @param int             $height Its printed height.
	 * @param int             $turn   Its turn, in degrees.
	 * @return array{frame: string, outside: string, bleed: string, art: string, cut: string, safe: string, deck: string, shape: string, holes: list<array{key: int, style: string}>}
	 */
	private static function styles( array $frame, DeckSize $size, int $x, int $y, int $width, int $height, int $turn ): array {
		$bleed  = $size->bleed();
		$art    = array( $x - intdiv( $width, 2 ), $y - intdiv( $height, 2 ), $width, $height );
		$turned = sprintf( 'rotate:%ddeg', $turn );
		return array(
			// As tall as the room the stylesheet gives the editor beside its controls (D-2251).
			'frame'   => sprintf( 'aspect-ratio:%1$d/%2$d;inline-size:calc(var(--cbuild-graphic-room,70vh)*%1$d/%2$d)', $frame[0], $frame[1] ),
			'outside' => self::box( $frame, $art ) . ';' . $turned,
			'bleed'   => self::outline( $frame, $bleed ),
			'art'     => self::box( array( $bleed->width, $bleed->length ), $art ) . ';' . $turned,
			'cut'     => self::outline( $frame, $size->cut() ),
			'safe'    => self::outline( $frame, $size->safe() ),
			// The graphic on the deck's own box, which the picture's deck layer fills: the cut line, cropped to it.
			'deck'    => self::box( array( $size->cut()->width, $size->cut()->length ), $art ) . ';' . $turned,
			// The cut line's box, its ends rounded, where the picture shows the deck's photo: a deck with no layer image
			// has no outline of its own to cut the graphic by (D-2250).
			'shape'   => self::shape( $size->cut() ),
			'holes'   => array_map(
				static fn( array $hole, int $key ): array => array(
					'key'   => $key,
					'style' => self::box( $frame, array( $hole[0], $hole[1], 0, 0 ) ),
				),
				$size->holes,
				array_keys( $size->holes )
			),
		);
	}

	/**
	 * An outline's box in a frame, its ends rounded by half its width.
	 *
	 * @param array{int, int} $frame   The frame's width and length.
	 * @param Outline         $outline The outline.
	 */
	private static function outline( array $frame, Outline $outline ): string {
		$box = self::box( $frame, array( -intdiv( $outline->width, 2 ), -intdiv( $outline->length, 2 ), $outline->width, $outline->length ) );
		return sprintf( '%s;border-radius:50%%/%s%%', $box, self::share( $outline->round(), $outline->length ) );
	}

	/**
	 * An outline on its own: its ratio, its ends rounded by half its width.
	 *
	 * @param Outline $outline The outline.
	 */
	private static function shape( Outline $outline ): string {
		return sprintf( 'aspect-ratio:%d/%d;border-radius:50%%/%s%%', $outline->width, $outline->length, self::share( $outline->round(), $outline->length ) );
	}

	/**
	 * A box, given from the frame's middle, as its place and size in shares of the frame, which the stylesheet reads as
	 * it reads a layer's on the board.
	 *
	 * @param array{int, int}           $frame The frame's width and length.
	 * @param array{int, int, int, int} $box   Its left, top, width and height.
	 */
	private static function box( array $frame, array $box ): string {
		return LayerPlace::of( $box[0] + intdiv( $frame[0], 2 ), $box[1] + intdiv( $frame[1], 2 ), $box[2], $box[3], max( 1, $frame[0] ), max( 1, $frame[1] ) );
	}

	/**
	 * A part of a whole, in hundredths.
	 *
	 * @param int $part  The part.
	 * @param int $whole The whole.
	 */
	private static function share( int $part, int $whole ): string {
		return LayerPlace::decimal( 100 * $part / max( 1, $whole ) );
	}
}
