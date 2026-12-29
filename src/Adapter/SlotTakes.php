<?php
/**
 * Every part a slot takes, by ID.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Kit\DistinctIds;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotSources;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A slot's parts: those its finds give and those it names, each once. `WooKitCache` and `WooPartSlots` each joined the
 * two (the 1.14.0 whole read's SRV-41); `WooKitOffers` and `KitSlotOffers` keep the finds apart as well, as they need
 * them alone. Each once through `Domain\Kit\DistinctIds`, which Infection mutates (RR-S-3). A class of its own, as those
 * are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class SlotTakes {

	/**
	 * The IDs.
	 *
	 * @since 1.14.0
	 *
	 * @param SlotSources $sources A slot's sources.
	 * @return list<int>
	 */
	public static function ids( SlotSources $sources ): array {
		return DistinctIds::of( array( ...WooSourceFinds::found( $sources ), ...$sources->products ) );
	}
}
