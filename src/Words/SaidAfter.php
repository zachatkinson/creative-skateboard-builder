<?php
/**
 * A note's sentence, then what WooCommerce said, where it said anything.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A sentence for staff, then "It said: …" with what WooCommerce or the payment method said, and no empty "It said:"
 * where it said nothing. `NotRefundedWords::note()` and `PaidBackWords::failed()` each wrote the rule (the 1.14.0 whole
 * read's SRV-75, D-3871). A class of its own, as those are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class SaidAfter {

	/**
	 * The sentence, and what was said after it.
	 *
	 * @since 1.14.0
	 *
	 * @param string $sentence The note's sentence.
	 * @param string $said     What WooCommerce or the payment method said, or empty.
	 */
	public static function of( string $sentence, string $said ): string {
		if ( '' === $said ) {
			return $sentence;
		}
		/* translators: %s: what WooCommerce or the payment method said. */
		return ListWords::sentences( $sentence, sprintf( __( 'It said: %s', 'creative-skateboard-builder' ), $said ) );
	}
}
