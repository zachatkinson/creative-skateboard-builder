<?php
/**
 * Where Fill to edges puts a graphic from where it was.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function max;

/**
 * Fill to edges from where the graphic was (#423, D-4229; spec: The editor (A2)): at a width that covers the bleed, its
 * middle kept where it was along each of its own sides while it still covers, and past that brought back along that
 * side alone, as far as it must be. At the width `Framing::fill()` gives, the side it only just covers by is the deck's
 * middle; the other keeps the shopper's place. Until 1.15.0 a filled graphic was always centred.
 *
 * @since 1.15.0
 */
final class Filling {

	/**
	 * Where the graphic is filled to, from where it was.
	 *
	 * @since 1.15.0
	 *
	 * @param DeckSize  $deck The deck.
	 * @param ArtSize   $art  The graphic.
	 * @param Placement $was  Where it was, at the width that fills.
	 */
	public static function from( DeckSize $deck, ArtSize $art, Placement $was ): Placement {
		$bleed           = $deck->bleed();
		[ $side, $down ] = TurnedReach::sides( $was->turn );
		// Along each side, its middle may be as far from the deck's as half the side reaches past the bleed.
		$wide = max( 0, $was->width / 2 - TurnedReach::reach( $bleed, $side ) );
		$high = max( 0, $art->height( $was->width ) / 2 - TurnedReach::reach( $bleed, $down ) );
		$held = TurnedReach::held( $was->x, $was->y, $side, $down, $wide, $high );
		// Within the slack it is kept as it is, so a filled graphic filled again stays put, as `Covering::kept()` keeps one.
		if ( null === $held ) {
			return $was;
		}
		return new Placement( WrittenOffset::of( $held[0] ), WrittenOffset::of( $held[1] ), $was->width, $was->turn );
	}
}
