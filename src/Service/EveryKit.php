<?php
/**
 * Every kit the shop has, read.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Kit;
use CreativeBranding\SkateboardBuilder\Port\Kits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Every kit, without its name: what a part's slots are asked across (`PartSlotsOf::each()`). `LayerNeeds`,
 * `PartPhotos`, `PartRenditions` and `Admin\PartSpecs\PanelLookups` each wrote it (the 1.14.0 whole read's SRV-28);
 * `Adapter\WheelParts` keeps its own, as deptrac lets no adapter reach a service. A class of its own, as those are
 * earlier releases' (D-1351).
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
		return array_values( array_column( $kits->all(), 'kit' ) );
	}
}
