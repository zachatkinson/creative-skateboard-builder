<?php
/**
 * Whether Fit to deck would make a placed graphic sharper.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * The one rule for whether the advice on a graphic's resolution names Fit to deck (D-3297): only where Fit to deck's
 * width at the graphic's turn (`Framing::fit()`) is less than the placed width. At Fit to deck or smaller it makes the
 * graphic no smaller, so no sharper. The editor's advice, the proof's and the review's error summary all ask it
 * (Cowork's 1.11.0 review, #364, D-3710).
 *
 * @since 1.12.0
 */
final class FitAdvice {

	/**
	 * Whether Fit to deck would make the graphic sharper.
	 *
	 * @since 1.12.0
	 *
	 * @param DeckSize  $deck The deck.
	 * @param ArtSize   $art  The graphic's size in pixels.
	 * @param Placement $at   Where it is placed.
	 */
	public static function sharpens( DeckSize $deck, ArtSize $art, Placement $at ): bool {
		return Framing::fit( $deck, $art, $at->turn )->width < $at->width;
	}
}
