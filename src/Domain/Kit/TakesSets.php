<?php
/**
 * Whether a slot takes its part in sets.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * R7's rule, which the fit engine and the part's panel each wrote their own way (the 1.14.0 audit's ADM-307): a slot
 * whose build takes more than one unit of its part asks the part's Number in a set. A class of its own, since `Slot`
 * is 1.13.0's (D-1351).
 *
 * @since 1.14.0
 */
final class TakesSets {

	/**
	 * Whether the slot takes its part in sets: more than one unit a build, or a slot the kit lacks, whose units nobody
	 * knows.
	 *
	 * @since 1.14.0
	 *
	 * @param Slot|null $slot The slot, or null where the kit has none.
	 */
	public static function slot( ?Slot $slot ): bool {
		return null === $slot || $slot->units > 1;
	}
}
