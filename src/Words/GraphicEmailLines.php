<?php
/**
 * What the shopper's graphic emails say of the decision, above the order's details.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The emails' own lines, apart from the order's notes for staff, which name the deck (`ReviewWords::approved()`,
 * `refusedNote()`). The deck is named once in an email, in the order's details below these lines, and the days a
 * graphic adds once, on the deck's line (Cowork's 1.10.0 review, F9, #351, D-3253). On a class of its own, as
 * `ReviewWords` and `GraphicEmailWords` are 1.10.0's (D-1351).
 *
 * @since 1.11.0
 */
final class GraphicEmailLines {

	/**
	 * The approved email's line.
	 *
	 * @since 1.11.0
	 */
	public static function approved(): string {
		return __( 'The shop approved your graphic, and your deck goes to print.', 'creative-skateboard-builder' );
	}

	/**
	 * The refused email's line.
	 *
	 * @since 1.11.0
	 *
	 * @param string $reason   Why, as told in the email's language.
	 * @param bool   $refunded Whether the deck was refunded: not on an order not paid (D-2692).
	 * @param bool   $byHand   Whether the shop pays it back by hand, as the payment method can't (D-2826, D-3176).
	 */
	public static function refused( string $reason, bool $refunded, bool $byHand ): string {
		if ( ! $refunded ) {
			/* translators: %s: why the shop refused the graphic, a sentence. */
			return sprintf( __( 'The shop can\'t print your graphic. Nothing was taken for the deck, so there is nothing to refund. %s', 'creative-skateboard-builder' ), $reason );
		}
		if ( $byHand ) {
			/* translators: %s: why the shop refused the graphic, a sentence. */
			return sprintf( __( 'The shop can\'t print your graphic, and will pay you back for the deck. %s', 'creative-skateboard-builder' ), $reason );
		}
		/* translators: %s: why the shop refused the graphic, a sentence. */
		return sprintf( __( 'The shop can\'t print your graphic, and has refunded the deck. %s', 'creative-skateboard-builder' ), $reason );
	}

	/**
	 * What the refused email says comes next, after its line: whether the rest of the order goes ahead, and how to get a
	 * deck (Cowork's 1.10.0 review, F3, #346, D-3254).
	 *
	 * @since 1.11.0
	 *
	 * @param bool $rest      Whether the order holds more than the refused deck: from 1.12.0, where the deck's build is
	 *                        assembled, more than that build.
	 * @param bool $assembled From 1.12.0, whether the deck's build is assembled: then the board waits for its deck, as
	 *                        the Build box and the ticket say (D-3294), and the shop can't assemble it without one
	 *                        (Cowork's 1.11.0 review, #365, D-3713). False unless given.
	 * @return list<string>
	 */
	public static function next( bool $rest, bool $assembled = false ): array {
		$said = array();
		if ( $assembled ) {
			$said[] = __( 'Your board waits for its deck, as the shop can\'t assemble it without one.', 'creative-skateboard-builder' );
		}
		if ( $rest ) {
			$said[] = __( 'The rest of your order goes ahead as ordered.', 'creative-skateboard-builder' );
		}
		$said[] = __( 'To get a deck, reply to this email to choose one of the shop\'s decks, or upload another graphic in the builder and order the deck again.', 'creative-skateboard-builder' );
		return $said;
	}
}
