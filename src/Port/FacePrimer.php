<?php
/**
 * Wheel faces read ahead, in one query.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Catalogue check asks the 3D view's reading of each wheel part's photo it offers (#266, D-2197), and each kept
 * answer would be a query of its own. An interface of its own, not a method of `WheelFaces`, as a request that began
 * on 1.8.0 holds 1.8.0's `WheelFaces` (D-1352): the shop's wheel faces implement both, and the check asks for it of
 * the faces it is given.
 *
 * @since 1.9.0
 */
interface FacePrimer {

	/**
	 * Read what is kept for these wheel parts' photos together, before each is asked for.
	 *
	 * @since 1.9.0
	 *
	 * @param list<int> $parts The wheel parts' product IDs.
	 */
	public function prime( array $parts ): void;
}
