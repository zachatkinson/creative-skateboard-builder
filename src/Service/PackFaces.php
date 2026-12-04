<?php
/**
 * The Catalogue check's mixed packs whose faces fall back.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\WheelPacks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A wheel product set as a mixed pack, by its tick or its list, where nothing it holds would give the 3D view a face:
 * no wheel it lists is a published wheel part now, and it has no gallery photo the tick would read (M18, L2-3, D-1903).
 * The 3D view then draws its wheels with the plain face. Said, not a fix: the pack is offered and drawn. Read from the
 * stored pack and the gallery's count; the domain's order of the faces' sources (lane 3's L3-5) refines it.
 *
 * @since 1.8.0
 */
final class PackFaces {

	/**
	 * The finding's code. It is about the pack's product.
	 *
	 * @since 1.8.0
	 */
	public const string FALLS_BACK = 'pack_faces_fall_back';

	/**
	 * Each pack whose faces fall back, in product ID order.
	 *
	 * @since 1.8.0
	 *
	 * @param WheelPacks $packs The packs.
	 * @return list<CheckFinding>
	 */
	public static function findings( WheelPacks $packs ): array {
		$all = $packs->all();
		if ( array() === $all ) {
			return array();
		}
		$wheels = $packs->wheelParts( ...array_values( array_unique( array_merge( array(), ...array_column( $all, 'wheels' ) ) ) ) );
		$found  = array();
		foreach ( $all as $pack => $held ) {
			$listed  = array_intersect( $held['wheels'], $wheels );
			$gallery = $held['mixed'] && $held['gallery'] > 0;
			if ( array() === $listed && ! $gallery ) {
				$found[] = new CheckFinding( self::FALLS_BACK, $pack );
			}
		}
		return $found;
	}
}
