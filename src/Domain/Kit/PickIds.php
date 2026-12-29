<?php
/**
 * A build's picks as their parts' IDs, by slot, in the kit's step order.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Kit;

/**
 * The picks as a part ID by slot, in the kit's step order, an empty slot left out: what a saved build keeps and what
 * a ready build offers, where `SavedCheck` and `GuidedBuilds` each walked the slots by hand (the 1.14.0 whole read's
 * DOM-12). A class of its own, as `Picks` and `BuildParts` shipped before 1.14.0 take no new static method (D-1612).
 *
 * @since 1.14.0
 */
final class PickIds {

	/**
	 * The picks' part IDs, by slot, in the kit's step order.
	 *
	 * @since 1.14.0
	 *
	 * @param Kit   $kit   The kit, whose slots give the order.
	 * @param Picks $picks The picks.
	 * @return array<string, int>
	 */
	public static function of( Kit $kit, Picks $picks ): array {
		$ids = array();
		foreach ( $kit->slots->keys() as $slot ) {
			$part = $picks->part( $slot );
			if ( null !== $part ) {
				$ids[ $slot ] = $part->id;
			}
		}
		return $ids;
	}
}
