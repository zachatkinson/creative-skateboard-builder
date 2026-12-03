<?php
/**
 * What a build pays for an option.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Pricing;

use CreativeBranding\SkateboardBuilder\Domain\Fit\Option;

/**
 * What a build pays for an option, the one place a part's cost to a build is worked out (the 1.6.0 audit's S1-2,
 * D-1201). Not on `Pricer`, which a request that began on 1.6.0 can hold without it (D-1351).
 *
 * @since 1.7.0
 */
final class PartCost {

	/**
	 * What a build pays for an option: its price for one with the discount off, rounded half up, times as many as the
	 * build takes. Null for a part with no set size where the slot takes more than one, which has no quantity and so
	 * no price in a build. The one place a part's cost to a build is worked out (the 1.6.0 audit's S1-2).
	 *
	 * @since 1.7.0
	 *
	 * @param Option $option   The option.
	 * @param int    $discount The build discount in basis points; none, the shelf price, where it is left out.
	 */
	public static function of( Option $option, int $discount = 0 ): ?int {
		return null === $option->quantity ? null : $option->quantity * Pricer::discounted( $option->part->price, $discount );
	}
}
