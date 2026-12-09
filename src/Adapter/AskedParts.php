<?php
/**
 * A build's parts, as the shop says each is now.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Slot;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Port\PartFact;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooKitOffers::picked()'s rule (issue #26, D-134): each ID asked is read once, all together, and a slot keeps its
 * part only where its sources offer that part. What the shop says of the parts is WooShopFacts', given as a closure,
 * so the rule is unit tested apart from WooCommerce (TEST-1, D-2141).
 *
 * @since 1.9.0 Until 1.8.0, `WooKitOffers::picked()`.
 */
final class AskedParts {

	/**
	 * The parts, by the keys asked; a key is left out when its ID is not one of its slot's parts.
	 *
	 * @since 1.9.0
	 *
	 * @param array<int|string, array{Slot, int}>      $asked By any key: one of a kit's slots, and a product's or
	 *                                                        variation's ID.
	 * @param Closure(list<int>): array<int, PartFact> $says  What the shop says now of these IDs, by ID.
	 * @return array<int|string, Part>
	 */
	public static function of( array $asked, Closure $says ): array {
		$ids   = array_values( array_unique( array_column( $asked, 1 ) ) );
		$read  = array() === $ids ? array() : $says( $ids );
		$parts = array();
		foreach ( $asked as $key => [ $slot, $id ] ) {
			// Read alone, the ID is the one part its slot can offer, or none.
			foreach ( WooSlotParts::of( $slot->sources, WooSourceFinds::found( $slot->sources ), array( $id => $read[ $id ] ) ) as $part ) {
				$parts[ $key ] = $part;
			}
		}
		return $parts;
	}
}
