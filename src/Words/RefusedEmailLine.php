<?php
/**
 * The refused email's own line.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * What the Graphic refused email says of the decision, above the order's details: that the shop can't print the
 * graphic, and why. What became of the deck's price (refunded, paid back by hand, or nothing taken) is the deck's
 * line's, in those details (`ProofWords::ordered()`), said once there (the 1.12.0 diff audit, UX-1, D-3761), as the
 * deck is named once (#351, D-3253) and its waiting and price are said once (D-3742). On a class of its own, as
 * `GraphicEmailLines::refused()` keeps 1.11.0's arguments for a request that began on 1.11.0 (D-208, D-1614).
 *
 * @since 1.12.0
 */
final class RefusedEmailLine {

	/**
	 * The line.
	 *
	 * @since 1.12.0
	 *
	 * @param string $reason Why, as told in the email's language.
	 */
	public static function of( string $reason ): string {
		return ListWords::sentencesOf( array( __( 'The shop can\'t print your graphic.', 'creative-skateboard-builder' ), $reason ) );
	}
}
