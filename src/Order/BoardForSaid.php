<?php
/**
 * Who a board is for, in words.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Order;

use CreativeBranding\SkateboardBuilder\Front\BoardFor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The words for an answer a kit's order line keeps (#380, D-3891), said one way on the order screen and in the
 * personal data export (D-3958).
 *
 * @since 1.13.0
 */
final class BoardForSaid {

	/**
	 * The answer's words, or null where the value is no answer a line keeps.
	 *
	 * @since 1.13.0
	 *
	 * @param mixed $stored The value as the line keeps it: `skate`, `first` or `gift`.
	 */
	public static function of( mixed $stored ): ?string {
		return match ( BoardFor::read( $stored ) ) {
			BoardFor::Skate => __( 'The shopper, who already skates', 'creative-skateboard-builder' ),
			BoardFor::First => __( 'The shopper\'s first board', 'creative-skateboard-builder' ),
			BoardFor::Gift  => __( 'A gift', 'creative-skateboard-builder' ),
			default         => null,
		};
	}
}
