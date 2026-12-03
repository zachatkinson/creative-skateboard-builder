<?php
/**
 * A build's picks, each with its slot.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * What `Kits::picked()` is asked for a build: each pick whose key is one of the kit's slots, with that slot, in the
 * picks' order (C-112). Its own class, not a method of `Slots`: a request that began on 1.6.0 can hold 1.6.0's
 * `Slots`, which would lack it (D-1352).
 *
 * @since 1.7.0
 */
final class SlotPicks {

	/**
	 * Each pick of a slot with its slot; a key that is no slot's is left out.
	 *
	 * @since 1.7.0
	 *
	 * @param Slots              $slots The kit's slots.
	 * @param array<string, int> $picks The part's ID for each slot filled.
	 * @return array<string, array{Slot, int}>
	 */
	public static function asked( Slots $slots, array $picks ): array {
		$asked = array();
		foreach ( $picks as $key => $part ) {
			$slot = $slots->get( $key );
			if ( null !== $slot ) {
				$asked[ $key ] = array( $slot, $part );
			}
		}
		return $asked;
	}
}
