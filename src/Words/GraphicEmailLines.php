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
