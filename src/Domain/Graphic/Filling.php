<?php
/**
 * Where Fill to edges puts a graphic from where it was.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function abs;
use function ceil;
use function max;
use function min;

/**
 * Fill to edges from where the graphic was (#443, D-4290; spec: The editor (A2)). A graphic that already covers the
 * bleed is left as it is. One that doesn't is made only as much larger as it must be to cover, about its own middle, so
 * it stays where the shopper put it; only at the widest a graphic prints at (`Placement::WIDEST` deck lengths), where
 * growing alone can't cover, is its middle brought back along each of its own sides, as far as it must be. Until 1.16.0
 * it was set to the narrowest width that covers centred and kept where that width still covered (#423, D-4229), which
 * shrank a graphic made larger and brought art as narrow as the deck's shape back to the middle across; until 1.15.0 it
 * was always centred.
 *
 * @since 1.15.0
 */
final class Filling {

	/**
	 * Where the graphic is filled to, from where it was.
	 *
	 * @since 1.15.0 From 1.16.0 `$was` is where it was at its own width, not at the width that fills (#443).
	 *
	 * @param DeckSize  $deck The deck.
	 * @param ArtSize   $art  The graphic.
	 * @param Placement $was  Where it was.
	 */
	public static function from( DeckSize $deck, ArtSize $art, Placement $was ): Placement {
		$held = $was->within( $deck );
		if ( array() === Covering::bare( $deck, $art, $held ) ) {
			return $held;
		}
		$bleed           = $deck->bleed();
		[ $side, $down ] = TurnedReach::sides( $held->turn );
		$reach           = array( TurnedReach::reach( $bleed, $side ), TurnedReach::reach( $bleed, $down ) );
		// It covers where each half side reaches past its middle as far as the bleed reaches past the deck's that way.
		$across = 2 * ( $reach[0] + abs( $held->x * $side[0] + $held->y * $side[1] ) );
		$along  = 2 * ( $reach[1] + abs( $held->x * $down[0] + $held->y * $down[1] ) ) * $art->width / $art->height;
		$width  = (int) min( Placement::WIDEST * $deck->length, ceil( max( $across, $along ) ) );
		// At the widest, along each side its middle may be as far from the deck's as half the side reaches past the bleed:
		// across, four deck lengths always reach past it; along, art far wider than high may not.
		$wide = $width / 2 - $reach[0];
		$high = max( 0, $art->height( $width ) / 2 - $reach[1] );
		// Short of the widest it is held, and its middle, written whole already, is written as it was.
		[ $x, $y ] = TurnedReach::held( $held->x, $held->y, $side, $down, $wide, $high ) ?? array( $held->x, $held->y );
		return new Placement( WrittenOffset::of( $x ), WrittenOffset::of( $y ), $width, $held->turn );
	}
}
