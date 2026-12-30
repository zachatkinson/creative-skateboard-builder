<?php
/**
 * The editor's framings.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * Fit to deck, Fill to edges and Reset (spec: The editor (A2)), as the editor asks for them by code. Fit and Fill keep
 * the graphic's turn, and Fill its place where it still covers (#423); Reset unturns it.
 *
 * @since 1.9.0
 */
enum Frame: string {

	/**
	 * Fit to deck.
	 */
	case Fit = 'fit';

	/**
	 * Fill to edges.
	 */
	case Fill = 'fill';

	/**
	 * Reset.
	 */
	case Reset = 'reset';

	/**
	 * Where the framing puts a graphic.
	 *
	 * @since 1.9.0
	 *
	 * @param DeckSize       $deck The deck.
	 * @param ArtSize        $art  The graphic.
	 * @param Placement|null $was  Where it was, or null where it was not placed yet.
	 */
	public function placed( DeckSize $deck, ArtSize $art, ?Placement $was ): Placement {
		if ( self::Fill === $this ) {
			// From 1.15.0 the graphic keeps its place where it still covers (#423, D-4229); a first fill is centred.
			$filled = Framing::fill( $deck, $art, null === $was ? 0 : $was->within( $deck )->turn );
			return Filling::from( $deck, $art, new Placement( $was->x ?? 0, $was->y ?? 0, $filled->width, $filled->turn ) );
		}
		return self::Reset === $this || null === $was ? Framing::reset( $deck, $art ) : Framing::fit( $deck, $art, $was->within( $deck )->turn );
	}
}
