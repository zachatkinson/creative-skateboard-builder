<?php
/**
 * The Catalogue check's mixed packs whose faces fall back.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Port\WheelPackFaces;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A wheel product set as a mixed pack, by its tick or its list, whose wheels the 3D view would draw with no face of
 * their own (M18, L2-3, D-1903). The check asks the 3D view's own reading (`Port\WheelPackFaces`, whose adapter runs
 * `Domain\Scene\PackFaces::of()`), so the two can't disagree (D-2010): a listed wheel that is no published wheel part
 * now or whose photo gives no face, fewer than four gallery photos for a ticked pack, and a featured photo that no
 * split reads all count, as the view counts them. Said, not a fix: the pack is offered and drawn.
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
	 * @param WheelPacks     $packs The packs.
	 * @param WheelPackFaces $faces The 3D view's reading of each pack's faces.
	 * @return list<CheckFinding>
	 */
	public static function findings( WheelPacks $packs, WheelPackFaces $faces ): array {
		$found = array();
		foreach ( array_keys( $packs->all() ) as $pack ) {
			if ( array() === $faces->faces( $pack ) ) {
				$found[] = new CheckFinding( self::FALLS_BACK, $pack );
			}
		}
		return $found;
	}
}
