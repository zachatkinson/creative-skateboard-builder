<?php
/**
 * The parts' photos read for the 3D view ahead of a shopper's request.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Port\EveryKit;
use CreativeBranding\SkateboardBuilder\Port\Kits;
use CreativeBranding\SkateboardBuilder\Port\PartColours;
use CreativeBranding\SkateboardBuilder\Port\WheelFaces;
use CreativeBranding\SkateboardBuilder\Port\WheelPackFaces;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads what the 3D view takes from a part's photos in the index job, so the state route and the builder's page read
 * only what is kept (the 1.8.0 audit, D-2012; the plan's "sampling only in the index job and kept per attachment"): a
 * wheel's face and a pack's four faces where a kit offers the part as wheels, and a part's colour where a kit offers it
 * as trucks, bearings or hardware. Each reader keeps its answer for 30 days by the photo, so asking it here is the
 * warming. A part no kit offers in those slots is not read.
 *
 * @since 1.8.0
 */
final class PartPhotos {

	/**
	 * The slots whose parts the view colours from their photos.
	 */
	private const array COLOURED = array( SlotKey::TRUCKS, SlotKey::BEARINGS, SlotKey::HARDWARE );

	/**
	 * Constructor.
	 *
	 * @since 1.8.0
	 *
	 * @param Kits           $kits    Which slots offer a part.
	 * @param PartColours    $colours A part's colour.
	 * @param WheelFaces     $faces   A wheel's face.
	 * @param WheelPackFaces $packs   A pack's faces.
	 */
	public function __construct( private Kits $kits, private PartColours $colours, private WheelFaces $faces, private WheelPackFaces $packs ) {}

	/**
	 * Read these parts' photos, as the view will ask for them.
	 *
	 * @since 1.8.0
	 *
	 * @param int ...$parts Parts' IDs.
	 */
	public function warm( int ...$parts ): void {
		$kits = EveryKit::of( $this->kits );
		// Every part's slots in one product read where the kits can, not a read a part (the 1.9.0 audit's ALL-A2-3,
		// D-1774).
		$each = array() === $parts ? array() : PartSlotsOf::each( $this->kits, $parts, $kits );
		foreach ( $parts as $part ) {
			$slots = $each[ $part ] ?? array();
			if ( in_array( SlotKey::WHEELS, $slots, true ) ) {
				$this->faces->of( $part );
				$this->packs->faces( $part );
			}
			if ( array() !== array_intersect( self::COLOURED, $slots ) ) {
				$this->colours->of( $part );
			}
		}
	}
}
