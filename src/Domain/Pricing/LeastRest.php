<?php
/**
 * The least the other parts of a complete cost together, beside a deck.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Pricing;

use CreativeBranding\SkateboardBuilder\Domain\Fit\SlotOptions;

/**
 * Deck-alone mode's "Parts from" (#374, D-3815): for each slot given, its cheapest part in stock among those that fit
 * the deck, as the build would charge it, summed. The domain's, as every price rule is (the 1.13.0 whole read's F5-6,
 * D-3967); the view words it.
 *
 * @since 1.13.0
 */
final class LeastRest {

	/**
	 * The sum, or null where a slot has no part the shop holds enough of (`Option::available()`, D-3876) that
	 * fits and has a price in a build.
	 *
	 * @since 1.13.0
	 *
	 * @param list<SlotOptions> $slots    The slots a complete requires but the deck, each checked against the deck.
	 * @param int               $discount The build discount in basis points.
	 */
	public static function of( array $slots, int $discount ): ?int {
		$total = 0;
		foreach ( $slots as $slot ) {
			$costs = array();
			foreach ( $slot->offered as $option ) {
				$cost = $option->available() ? PartCost::of( $option, $discount ) : null;
				if ( null !== $cost ) {
					$costs[] = $cost;
				}
			}
			if ( array() === $costs ) {
				return null;
			}
			$total += min( $costs );
		}
		return $total;
	}
}
