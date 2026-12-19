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
	 * @api Nothing of this release calls it: from 1.12.0 the refused email's line is `RefusedEmailLine::of()`, which
	 *      leaves what became of the deck's price to the deck's line (the 1.12.0 diff audit, UX-1, D-3761). 1.11.0's
	 *      `GraphicRefusedEmail` calls it with three arguments, and a request that began on 1.11.0 still runs it
	 *      (D-208, D-1614). It goes in 2.0.0, with the other removals.
	 *
	 * @param string $reason   Why, as told in the email's language.
	 * @param bool   $refunded Whether the deck was refunded: not on an order not paid (D-2692).
	 * @param bool   $byHand   Whether the shop pays it back by hand, as the payment method can't (D-2826, D-3176).
	 */
	public static function refused( string $reason, bool $refunded, bool $byHand ): string {
		if ( ! $refunded ) {
			// That the deck comes off what the shopper pays is the deck's line's, in the order's details below the email
			// (RefusedLines, the 1.12.0 release audit, D-3742), as the deck is named once (#351, D-3253).
			return ListWords::sentencesOf( array( __( 'The shop can\'t print your graphic. Nothing was taken for the deck, so there is nothing to refund.', 'creative-skateboard-builder' ), $reason ) );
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
	 * @param bool $rest Whether the order holds more than the refused deck: from 1.12.0, where the deck's build is
	 *                   assembled, more than that build. That an assembled board waits for its deck is the deck's line's,
	 *                   in the order's details below the email (Cowork's 1.11.0 review, #365, D-3713; the 1.12.0
	 *                   release audit, D-3742).
	 * @return list<string>
	 */
	public static function next( bool $rest ): array {
		$said = array();
		if ( $rest ) {
			$said[] = __( 'The rest of your order goes ahead as ordered.', 'creative-skateboard-builder' );
		}
		$said[] = __( 'To get a deck, reply to this email to choose one of the shop\'s decks, or upload another graphic in the builder and order the deck again.', 'creative-skateboard-builder' );
		return $said;
	}
}
