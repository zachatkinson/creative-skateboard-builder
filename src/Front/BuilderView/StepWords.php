<?php
/**
 * What a step says in words (S14-1, D-1142).
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Front\BuilderView;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Front\BuildLink;
use CreativeBranding\SkateboardBuilder\Front\StateAnswer;
use CreativeBranding\SkateboardBuilder\Service\State;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What a step says in words.
 *
 * Its question, why it lists nothing, what is missing, what a search for nothing says, the search's label, and Back.
 *
 * @since 1.7.0
 */
final class StepWords {

	/**
	 * Why a step lists nothing: the filters a shopper set, the deck width chosen where no deck in it is in stock (F36,
	 * #159), or the parts before it, with the way on: an earlier pick to change (S11-12).
	 *
	 * @param BuildLink $link  The address.
	 * @param string    $width The deck width chosen, as the step's width buttons say it, or empty.
	 */
	public static function nothing( BuildLink $link, string $width ): string {
		if ( '' !== $link->brand || '' !== $link->size || array() !== $link->shelf->chips ) {
			return __( 'No part matches these filters.', 'creative-skateboard-builder' );
		}
		return '' === $width
			? __( 'Nothing the shop has fits the parts before this step. Change an earlier pick to see more.', 'creative-skateboard-builder' )
			/* translators: %s: a deck width, such as 8.25″. */
			: sprintf( __( 'No %s deck is in stock right now.', 'creative-skateboard-builder' ), $width );
	}

	/**
	 * A step's heading (D-269): from 1.5.0 its slot's own question where the kit gives one, and the builder's words
	 * otherwise, as `cbuild_kit_text` answers it with `slot_question`. An empty answer keeps the question asked
	 * (the options audit's C1, D-652).
	 *
	 * @param State  $state The build.
	 * @param string $name  The step's name, as the kit gives it.
	 */
	public static function asked( State $state, string $name ): string {
		$own      = $state->kit->settings->question( $state->step );
		$question = '' !== $own ? $own : self::question( $state->step, $name );
		$said     = StateAnswer::text( $question, 'slot_question', $state->id, $state->step );
		return '' !== trim( $said ) ? $said : $question;
	}

	/**
	 * A step's question, as its heading shows it (D-269). A slot of a kind the plugin does not name asks with its own
	 * name.
	 *
	 * @param string $slot The step's slot.
	 * @param string $name The step's name, as the kit gives it.
	 */
	private static function question( string $slot, string $name ): string {
		return match ( $slot ) {
			SlotKey::DECK     => __( 'Choose your deck', 'creative-skateboard-builder' ),
			SlotKey::TRUCKS   => __( 'Choose your trucks', 'creative-skateboard-builder' ),
			SlotKey::WHEELS   => __( 'Choose your wheels', 'creative-skateboard-builder' ),
			SlotKey::BEARINGS => __( 'Choose your bearings', 'creative-skateboard-builder' ),
			SlotKey::RISERS   => __( 'Choose your risers', 'creative-skateboard-builder' ),
			SlotKey::HARDWARE => __( 'Choose your hardware', 'creative-skateboard-builder' ),
			SlotKey::GRIP     => __( 'Choose your grip tape', 'creative-skateboard-builder' ),
			default           => $name,
		};
	}

	/**
	 * What a step's Next says is missing when it is pressed before the step has a pick (#100): the step's own part, as
	 * its question names it, and a slot the plugin does not name by its label.
	 *
	 * @param string $slot The step's slot.
	 * @param string $name The step's label.
	 */
	public static function missing( string $slot, string $name ): string {
		return match ( $slot ) {
			SlotKey::DECK     => __( 'Choose your deck first.', 'creative-skateboard-builder' ),
			SlotKey::TRUCKS   => __( 'Choose your trucks first.', 'creative-skateboard-builder' ),
			SlotKey::WHEELS   => __( 'Choose your wheels first.', 'creative-skateboard-builder' ),
			SlotKey::BEARINGS => __( 'Choose your bearings first.', 'creative-skateboard-builder' ),
			SlotKey::RISERS   => __( 'Choose your risers first.', 'creative-skateboard-builder' ),
			SlotKey::HARDWARE => __( 'Choose your hardware first.', 'creative-skateboard-builder' ),
			SlotKey::GRIP     => __( 'Choose your grip tape first.', 'creative-skateboard-builder' ),
			/* translators: %s: a step's name, such as Stickers. */
			default           => sprintf( __( '%s: make a choice first.', 'creative-skateboard-builder' ), $name ),
		};
	}

	/**
	 * "No decks match Rascals.", in the step's own words.
	 *
	 * @param string $slot  The step's slot.
	 * @param string $query What the shopper searched for.
	 */
	public static function noMatch( string $slot, string $query ): string {
		return sprintf(
			match ( $slot ) {
				/* translators: %s: what the shopper searched for. */
				SlotKey::DECK     => __( 'No decks match %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::TRUCKS   => __( 'No trucks match %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::WHEELS   => __( 'No wheels match %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::BEARINGS => __( 'No bearings match %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::RISERS   => __( 'No risers match %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::HARDWARE => __( 'No hardware matches %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				SlotKey::GRIP     => __( 'No grip tape matches %s.', 'creative-skateboard-builder' ),
				/* translators: %s: what the shopper searched for. */
				default           => __( 'No parts match %s.', 'creative-skateboard-builder' ),
			},
			$query
		);
	}

	/**
	 * What a step's search box is called.
	 *
	 * @param string $slot The step's slot.
	 */
	public static function searchLabel( string $slot ): string {
		return match ( $slot ) {
			SlotKey::DECK     => __( 'Search decks', 'creative-skateboard-builder' ),
			SlotKey::TRUCKS   => __( 'Search trucks', 'creative-skateboard-builder' ),
			SlotKey::WHEELS   => __( 'Search wheels', 'creative-skateboard-builder' ),
			SlotKey::BEARINGS => __( 'Search bearings', 'creative-skateboard-builder' ),
			SlotKey::RISERS   => __( 'Search risers', 'creative-skateboard-builder' ),
			SlotKey::HARDWARE => __( 'Search hardware', 'creative-skateboard-builder' ),
			SlotKey::GRIP     => __( 'Search grip tape', 'creative-skateboard-builder' ),
			default           => __( 'Search parts', 'creative-skateboard-builder' ),
		};
	}

	/**
	 * Back to a step, by its name.
	 *
	 * @param string $name The step's name, such as Deck.
	 */
	public static function back( string $name ): string {
		/* translators: %s: a step's name, such as Deck. */
		return sprintf( __( 'Back: %s', 'creative-skateboard-builder' ), $name );
	}
}
