<?php
/**
 * The Catalogue check's wheels whose photos give the 3D view no face.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Port\FacePrimer;
use CreativeBranding\SkateboardBuilder\Port\WheelFaces;
use CreativeBranding\SkateboardBuilder\Port\WheelPacks;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A wheel part a kit offers whose featured photo the 3D view reads no face from, with why: the domain's code, or the
 * adapter's where the file could not be read (#266, D-2197). The check asks the 3D view's own reading
 * (`Port\WheelFaces`), so the two can't disagree, as with the packs (D-2010). A part that takes a mixed pack is the
 * pack's: its faces are the pack's, and `pack_faces_fall_back` says where they fall back. A part with no photo is not
 * said: the view draws it plain, as it draws any wheel with no face. Said, not a fix: the wheel is offered and drawn.
 *
 * @since 1.9.0
 */
final class WheelFaceFindings {

	/**
	 * The finding's code. It is about the wheel part, with `values.why` the reason's code.
	 *
	 * @since 1.9.0
	 */
	public const string REFUSED = 'wheel_face_refused';

	/**
	 * Each wheel part offered in a kit's wheels slot whose photo gives no face, in part ID order, once for each kit's
	 * slot that offers it, in the kits' order.
	 *
	 * @since 1.9.0
	 *
	 * @param WheelFaces                                      $faces   The 3D view's reading of each wheel's photo.
	 * @param array<int, list<array{kit: int, slot: string}>> $offered Each part's kits and slots, by the part's ID.
	 * @param WheelPacks|null                                 $packs   The shop's mixed packs, where known.
	 * @return list<CheckFinding>
	 */
	public static function findings( WheelFaces $faces, array $offered, ?WheelPacks $packs = null ): array {
		$wheels = array();
		foreach ( $offered as $part => $places ) {
			$slots = array_values( array_filter( $places, static fn( array $place ): bool => SlotKey::WHEELS === $place['slot'] ) );
			if ( array() !== $slots ) {
				$wheels[ $part ] = $slots;
			}
		}
		$wheels = array_diff_key( $wheels, self::packed( $packs, array_keys( $wheels ) ) );
		ksort( $wheels );
		self::primer( $faces )?->prime( array_keys( $wheels ) );
		$found = array();
		foreach ( $wheels as $part => $slots ) {
			$why = $faces->of( $part )['refused'] ?? null;
			if ( null === $why ) {
				continue;
			}
			foreach ( $slots as $place ) {
				$found[] = new CheckFinding( self::REFUSED, $part, $place['kit'], $place['slot'], values: array( 'why' => $why ) );
			}
		}
		return $found;
	}

	/**
	 * The faces, where they read ahead: 1.9.0's do, and a request that began on 1.8.0 holds faces that do not (D-1352).
	 *
	 * @param WheelFaces $faces The 3D view's reading.
	 */
	private static function primer( WheelFaces $faces ): ?FacePrimer {
		return $faces instanceof FacePrimer ? $faces : null;
	}

	/**
	 * The parts among these that take a mixed pack: a pack's own product, or a size of it.
	 *
	 * @param WheelPacks|null $packs The packs.
	 * @param list<int>       $parts The parts.
	 * @return array<int, int> The pack's product, by part.
	 */
	private static function packed( ?WheelPacks $packs, array $parts ): array {
		if ( null === $packs || array() === $parts ) {
			return array();
		}
		$all     = $packs->all();
		$holders = PackOnSize::holders( $packs )?->holders( ...$parts ) ?? array_combine( $parts, $parts );
		return array_filter( $holders, static fn( int $holder ): bool => isset( $all[ $holder ] ) );
	}
}
