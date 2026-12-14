<?php
/**
 * What a shopper is told of the deck's edges their graphic leaves blank.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\SafeEdge;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The blank-edge warning (#343, D-3172, D-3181; spec: The editor (A2)): where the graphic, as kept, leaves part of the
 * bleed bare, which edges, and the editor's control that covers them, as the safe area's line names its edges. The
 * legend's bleed line says what the bleed is for; this says where it is not met, live.
 *
 * @since 1.11.0
 */
final class BareWords {

	/**
	 * The warning, or nothing where the graphic covers the bleed.
	 *
	 * @since 1.11.0
	 *
	 * @param list<SafeEdge> $edges The edges left bare, as `Domain\Graphic\Covering::bare()` gives them.
	 */
	public static function of( array $edges ): string {
		if ( array() === $edges ) {
			return '';
		}
		return sprintf(
			/* translators: %s: the edges of the deck, such as "the nose and the left rail". "Fill to edges" is the editor's button of that name. */
			__( 'Your graphic leaves %s blank. Fill to edges covers the whole deck.', 'creative-skateboard-builder' ),
			ListWords::joined( array_map( self::edge( ... ), $edges ) )
		);
	}

	/**
	 * An edge of the deck, as the editor shows it, nose up.
	 *
	 * @param SafeEdge $edge The edge.
	 */
	private static function edge( SafeEdge $edge ): string {
		// Each in this sentence's context alone, so a language may put it as the sentence needs (D-2702).
		return match ( $edge ) {
			/* translators: An edge of the deck, completing "Your graphic leaves %s blank". */
			SafeEdge::Nose  => _x( 'the nose', 'an edge of the deck, in "Your graphic leaves %s blank"', 'creative-skateboard-builder' ),
			/* translators: An edge of the deck, completing "Your graphic leaves %s blank". */
			SafeEdge::Tail  => _x( 'the tail', 'an edge of the deck, in "Your graphic leaves %s blank"', 'creative-skateboard-builder' ),
			/* translators: An edge of the deck, completing "Your graphic leaves %s blank". */
			SafeEdge::Left  => _x( 'the left rail', 'an edge of the deck, in "Your graphic leaves %s blank"', 'creative-skateboard-builder' ),
			/* translators: An edge of the deck, completing "Your graphic leaves %s blank". */
			SafeEdge::Right => _x( 'the right rail', 'an edge of the deck, in "Your graphic leaves %s blank"', 'creative-skateboard-builder' ),
		};
	}
}
