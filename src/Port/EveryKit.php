<?php
/**
 * Every kit the shop has, read.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every kit, without its name: what a part's slots are asked across (`PartSlotsOf::each()`). `LayerNeeds`,
 * `PartPhotos`, `PartRenditions`, `Admin\PartSpecs\PanelLookups` and `Adapter\WheelParts` each wrote it (the 1.14.0
 * whole read's SRV-28). Beside the port it reads, which the services and the adapters may both reach (D-4195). A class
 * of its own, as those are earlier releases' (D-1351).
 *
 * @since 1.14.0
 */
final class EveryKit {

	/**
	 * The kits.
	 *
	 * @since 1.14.0
	 *
	 * @param Kits $kits The kits.
	 * @return list<Kit>
	 */
	public static function of( Kits $kits ): array {
		return array_column( $kits->all(), 'kit' );
	}
}
