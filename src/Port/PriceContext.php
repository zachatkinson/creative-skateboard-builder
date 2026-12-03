<?php
/**
 * What a part's shown price depends on beside the part.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says what a part's shown price depends on beside the part: what is kept of a part for a price (its card, its look,
 * its row of the parts table) is kept for each context (D-1119).
 *
 * @since 1.7.0
 */
interface PriceContext {

	/**
	 * The context a price is asked in now, as a short key that names no person.
	 *
	 * @since 1.7.0
	 */
	public function key(): string;
}
