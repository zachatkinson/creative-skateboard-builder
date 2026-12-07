<?php
/**
 * The product whose pack a part takes.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A pack is kept on its product (D-1901), and each of the product's sizes takes it (#256, D-2171). An interface of its
 * own, not a method of `WheelPacks`, as a request that began on 1.8.0 holds 1.8.0's `WheelPacks` (D-1352): the shop's
 * packs implement both, and the import's column and the Catalogue check ask for it of the packs they are given, so
 * nothing new is wired.
 *
 * @since 1.9.0
 */
interface PackHolders {

	/**
	 * The product whose pack each of these parts takes: a size's product, and any other part itself.
	 *
	 * @since 1.9.0
	 *
	 * @param int ...$parts Products' and variations' IDs.
	 * @return array<int, int> By the part's ID, for those that are posts.
	 */
	public function holders( int ...$parts ): array;
}
