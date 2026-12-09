<?php
/**
 * The variations that take any value of an attribute.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A variation set to "Any" of one of its product's attributes asks the shopper to choose the value on the product's
 * page, and WooCommerce's cart refuses it without one (includes/class-wc-cart.php:1306-1325 at 11.3.1). The builder
 * asks no such question, so it offers no such variation, and the Catalogue check names each (the 1.9.0 audit's
 * ALL-E3, D-2377). An interface of its own, which the parts kept out answer where they can, as 1.8.0's
 * `PartsKeptOut` has no such method (D-1352).
 *
 * @since 1.9.0
 */
interface AnyValues {

	/**
	 * The attributes each of these parts takes any value of, by their names as the shop shows them.
	 *
	 * @since 1.9.0
	 *
	 * @param int ...$parts Product or variation IDs.
	 * @return array<int, list<string>> By part, for the variations that take any value of one at least.
	 */
	public function takingAny( int ...$parts ): array;
}
