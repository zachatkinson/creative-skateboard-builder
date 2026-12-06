<?php
/**
 * The shop's Recommended order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The steps' Recommended order (the options audit's B1, D-661): best-selling first, the shop's star then the sales
 * count, the default; or the shop's own order, the menu order the Products screen's Sorting sets. `BuildTerms::ORDERS`
 * kept their values for 1.6.0's callers until 1.8.0 (the 1.6.0 audit's S1-12, D-1632, D-1956).
 *
 * @since 1.7.0
 */
enum RecommendedOrder: string {

	/**
	 * Featured, then by popularity: the default.
	 *
	 * @since 1.7.0
	 */
	case BestSelling = 'best_selling';

	/**
	 * The shop's own order.
	 *
	 * @since 1.7.0
	 */
	case MenuOrder = 'menu_order';
}
