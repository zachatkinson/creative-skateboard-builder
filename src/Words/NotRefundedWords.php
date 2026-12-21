<?php
/**
 * The order's note where WooCommerce didn't refund a refused deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The note for staff where WooCommerce didn't refund the deck (D-2693): with what it said, or without where it said
 * nothing, as where the line was gone meanwhile or the gateway's error had no message, not an empty "It said:" (the
 * 1.13.0 audit's W5-1, D-3871), as `PaidBackWords::failed()` says the paid-back note (D-3551). On a class of its own,
 * as `ReviewWords` is 1.10.0's (D-1351).
 *
 * @since 1.13.0
 */
final class NotRefundedWords {

	/**
	 * The note.
	 *
	 * @since 1.13.0
	 *
	 * @param string $said What WooCommerce or the payment method said, or empty.
	 */
	public static function note( string $said ): string {
		$failed = __( 'WooCommerce couldn\'t refund the deck, so the graphic is still waiting.', 'creative-skateboard-builder' );
		if ( '' === $said ) {
			return $failed;
		}
		/* translators: %s: what WooCommerce said. */
		return ListWords::sentences( $failed, sprintf( __( 'It said: %s', 'creative-skateboard-builder' ), $said ) );
	}
}
