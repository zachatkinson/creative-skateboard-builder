<?php
/**
 * What a new width does to the picked deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Service\ShelfView;
use CreativeBranding\SkateboardBuilder\Words\MeasureWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A width asked that is not the picked deck's moves the deck to its look in that width (#81, D-301), or, where its
 * look is not made in it, clears it, as Change on the width says (the M23 walkthrough's W1, D-4032). Each with what
 * the status says first. `Builder::moved()` asks it once it knows the width is new; a class of its own, as `Builder`
 * shipped in 1.12.0 (D-1351).
 *
 * @since 1.13.0
 */
final class NewWidth {

	/**
	 * The deck the build moves to, or null for none, and what to say of it.
	 *
	 * @since 1.13.0
	 *
	 * @param ShelfView|null $view   The deck step's shelf at the width asked.
	 * @param Option         $picked The picked deck.
	 * @param Measure        $asked  The width asked.
	 * @return array{part: int|null, said: string}
	 */
	public static function of( ?ShelfView $view, Option $picked, Measure $asked ): array {
		$name = '';
		foreach ( null === $view ? array() : array_merge( $view->listing->looks, $view->listing->soldOut ) as $card ) {
			if ( ! in_array( $picked->part, $card->look->parts(), true ) ) {
				continue;
			}
			// A deck with no name moves, or is cleared, all the same, and is not said with none.
			$name = $view->names[ $card->look->product ] ?? '';
			$size = $card->option->part->specs->measure( SpecKey::DeckWidth );
			if ( null !== $size && $card->option->part->id !== $picked->part->id ) {
				return array(
					'part' => $card->option->part->id,
					/* translators: 1: a deck's name, such as Hard Hat. 2: the width it is now, such as 8.5″. */
					'said' => '' === $name ? '' : sprintf( __( '%1$s is now %2$s.', 'creative-skateboard-builder' ), $name, MeasureWords::measure( $size ) ),
				);
			}
		}
		return array(
			'part' => null,
			/* translators: 1: a deck's name, such as Hard Hat. 2: the width asked, such as 8.5″. */
			'said' => '' === $name ? '' : sprintf( __( '%1$s is not made in %2$s, so it is cleared.', 'creative-skateboard-builder' ), $name, MeasureWords::measure( $asked ) ),
		);
	}
}
