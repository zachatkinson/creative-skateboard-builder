<?php
/**
 * The two sentences a refused deck's order line and its email say alike.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Words;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Said in the refused email and on the order's own page (My account, the order received page), from one home, so a
 * translator meets each once (the 1.12.0 walkthrough, defects 5 and 6, D-3732).
 *
 * @since 1.12.0
 */
final class RefusedLines {

	/**
	 * That an assembled board waits for its refused deck.
	 *
	 * @since 1.12.0
	 */
	public static function waits(): string {
		return __( 'Your board waits for its deck, as the shop can\'t assemble it without one.', 'creative-skateboard-builder' );
	}

	/**
	 * That a refused deck on an order not paid comes off what the shopper pays.
	 *
	 * @since 1.12.0
	 */
	public static function takenOff(): string {
		return __( 'The deck comes off what you pay.', 'creative-skateboard-builder' );
	}
}
