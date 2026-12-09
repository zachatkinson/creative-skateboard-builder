<?php
/**
 * Fit to deck, Fill to edges and Reset.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function ceil;
use function floor;
use function max;
use function min;

/**
 * The editor's three framings (spec: The editor (A2)), each the server's, each with the graphic's middle on the deck's:
 * Fit to deck, the whole graphic at its turn inside the cut line's box, as large as it goes; Fill to edges, the bleed's
 * box covered, up to the widest a graphic prints at (`Placement::WIDEST` deck lengths), so art wider than about 4 to 1
 * stops there short of the deck's ends, which the check names (D-2380); and Reset, Fit to deck unturned, which is also how a graphic is first placed and how the page with no
 * script places it.
 *
 * @since 1.9.0
 */
final class Framing {

	/**
	 * The whole graphic inside the cut line's box at its turn.
	 *
	 * @since 1.9.0
	 *
	 * @param DeckSize $deck The deck.
	 * @param ArtSize  $art  The graphic.
	 * @param int      $turn Its turn, in degrees from 0 to 359.
	 */
	public static function fit( DeckSize $deck, ArtSize $art, int $turn ): Placement {
		[ $cos, $sin ] = ArtSize::turned( $turn );
		$cut           = $deck->cut();
		// Turned, a graphic w wide and h high covers w cos + h sin across and w sin + h cos along, both in proportion
		// to its printed width.
		$across = $cut->width * $art->width / ( $art->width * $cos + $art->height * $sin );
		$along  = $cut->length * $art->width / ( $art->width * $sin + $art->height * $cos );
		return new Placement( 0, 0, (int) floor( min( $across, $along ) ), $turn );
	}

	/**
	 * The bleed's box covered by the graphic at its turn: it reaches past the cut line on every side. A width past the
	 * widest is held to it by `Placement::within()` (D-2380).
	 *
	 * @since 1.9.0
	 *
	 * @param DeckSize $deck The deck.
	 * @param ArtSize  $art  The graphic.
	 * @param int      $turn Its turn, in degrees from 0 to 359.
	 */
	public static function fill( DeckSize $deck, ArtSize $art, int $turn ): Placement {
		[ $cos, $sin ] = ArtSize::turned( $turn );
		$bleed         = $deck->bleed();
		// A turned graphic covers a box when the box, seen along the graphic's own sides, fits inside it.
		$wide = $bleed->width * $cos + $bleed->length * $sin;
		$high = ( $bleed->width * $sin + $bleed->length * $cos ) * $art->width / $art->height;
		return new Placement( 0, 0, (int) ceil( max( $wide, $high ) ), $turn );
	}

	/**
	 * Fit to deck, unturned.
	 *
	 * @since 1.9.0
	 *
	 * @param DeckSize $deck The deck.
	 * @param ArtSize  $art  The graphic.
	 */
	public static function reset( DeckSize $deck, ArtSize $art ): Placement {
		return self::fit( $deck, $art, 0 );
	}
}
