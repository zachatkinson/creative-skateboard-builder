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
 * The bare-deck line (#343, D-3181; #377, D-3820; spec: The editor (A2)): where the graphic, as kept, leaves part of
 * the bleed bare, that the rest of the deck stays bare, and the editor's control that covers it. The legend's bleed
 * line says what the bleed is for; this says where it is not met, live.
 *
 * @since 1.11.0
 */
final class BareWords {

	/**
	 * What the editor says where the graphic leaves part of the deck bare, as information, not a warning: from 1.13.0 a
	 * graphic need not cover the deck (#377, D-3820), and Fill to edges, in Adjust, is one tap away. Nothing where the
	 * graphic covers the bleed. Until 1.13.0 it named each edge left blank, and it still takes them: 1.12.0's `ArtView`
	 * calls it with the edges, an empty list where the graphic covers the bleed, across an update (D-1351, D-1614), so
	 * the test of the list stays here until no release a shop updates from calls it so (the 1.13.0 release audit's
	 * SRV-15).
	 *
	 * @since 1.11.0
	 *
	 * @param list<SafeEdge> $edges The edges left bare, as `Domain\Graphic\Covering::bare()` gives them.
	 */
	public static function of( array $edges ): string {
		if ( array() === $edges ) {
			return '';
		}
		/* translators: "Fill to edges" and "Adjust" are the editor's button and disclosure of those names. */
		return __( 'The rest of the deck stays bare maple. Fill to edges, in Adjust, covers the whole deck.', 'creative-skateboard-builder' );
	}
}
