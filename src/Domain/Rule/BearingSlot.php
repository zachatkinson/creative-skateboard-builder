<?php
/**
 * Whether the kit's Bearings slot counts as filled.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Rule;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;

/**
 * Whether a slot is the kit's Bearings and the wheels picked come with theirs (D-246), which the validator and the
 * ready builds both ask (the 1.6.0 audit's S1-16). Not on `BearingRule`, which a request that began on 1.6.0 can hold
 * without it (D-1351).
 *
 * @since 1.7.0
 */
final class BearingSlot {

	/**
	 * Whether the slot is the kit's Bearings and the wheels picked come with theirs, so that it counts as filled
	 * (D-246). The validator's rule for an empty slot and the ready builds' rule for a slot to fill both ask it (the
	 * 1.6.0 audit's S1-16).
	 *
	 * @since 1.7.0
	 *
	 * @param string $slot  The slot's key.
	 * @param Picks  $picks The picks.
	 */
	public static function filled( string $slot, Picks $picks ): bool {
		return SlotKey::BEARINGS === $slot && BearingRule::included( $picks );
	}
}
