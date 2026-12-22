<?php
/**
 * What staff read once a refused deck comes off an order not paid.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The order's note where a refusal took the deck off an order not paid (#386, D-3844). It follows the refused note,
 * which already says nothing was taken for the deck, so it says only what came off and the new total (D-3910).
 *
 * @since 1.13.0
 */
final class TakenOffWords {

	/**
	 * The note, with the order's total as it now is.
	 *
	 * @since 1.13.0
	 *
	 * @param string $total The order's new total, as WooCommerce writes a price, HTML.
	 */
	public static function note( string $total ): string {
		/* translators: %s: the order's new total, with its currency, as the shop writes a price. */
		return sprintf( __( 'The deck and its tax came off the order, and its total is now %s.', 'creative-skateboard-builder' ), $total );
	}
}
