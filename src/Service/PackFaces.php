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
 * split reads all count, as the view counts them. Said, not a fix: the pack is offered and drawn. A pack sold in sizes
 * is the product's, and each size takes it (#256, D-2171): the check asks the sizes the kits offer, as the view draws
 * them, and says the product, named with the kits and slots that offer a size it draws plain.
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
	 * Each pack whose faces fall back, in product ID order: once for each kit's slot that offers it, in the kits'
	 * order, as a part's findings name their kit and slot, and once with neither where no kit offers it (M18's
	 * walkthrough, D-2066).
	 *
	 * @since 1.8.0
	 *
	 * @param WheelPacks                                      $packs   The packs.
	 * @param WheelPackFaces                                  $faces   The 3D view's reading of each pack's faces.
	 * @param array<int, list<array{kit: int, slot: string}>> $offered Each part's kits and slots, by the part's ID.
	 * @return list<CheckFinding>
	 */
	public static function findings( WheelPacks $packs, WheelPackFaces $faces, array $offered = array() ): array {
		$all   = $packs->all();
		$parts = array();
		$asked = array_keys( $offered );
		// Packs that tell each size's product, as 1.9.0's do; with 1.8.0's, each part is its own.
		$holders = PackOnSize::holders( $packs );
		foreach ( array() === $all || array() === $asked ? array() : ( $holders?->holders( ...$asked ) ?? array_combine( $asked, $asked ) ) as $part => $holder ) {
			if ( isset( $all[ $holder ] ) ) {
				$parts[ $holder ][] = $part;
			}
		}
		$found = array();
		foreach ( array_keys( $all ) as $pack ) {
			foreach ( self::plain( $faces, $parts[ $pack ] ?? array(), $pack, $offered ) as $place ) {
				$found[] = new CheckFinding( self::FALLS_BACK, $pack, $place['kit'], $place['slot'] );
			}
		}
		return $found;
	}

	/**
	 * Where a pack is drawn plain: each kit and slot that offers a part of it the 3D view finds no faces for, each
	 * once; where no kit offers a part of it, no kit or slot, if the pack's own reading finds none.
	 *
	 * @param WheelPackFaces                                  $faces   The 3D view's reading.
	 * @param list<int>                                       $parts   The parts the kits offer that take the pack.
	 * @param int                                             $pack    The pack's product.
	 * @param array<int, list<array{kit: int, slot: string}>> $offered Each part's kits and slots.
	 * @return list<array{kit: int, slot: string}>
	 */
	private static function plain( WheelPackFaces $faces, array $parts, int $pack, array $offered ): array {
		if ( array() === $parts ) {
			return array() === $faces->faces( $pack ) ? array(
				array(
					'kit'  => 0,
					'slot' => '',
				),
			) : array();
		}
		$places = array();
		foreach ( $parts as $part ) {
			if ( array() !== $faces->faces( $part ) ) {
				continue;
			}
			foreach ( $offered[ $part ] as $place ) {
				if ( ! in_array( $place, $places, true ) ) {
					$places[] = $place;
				}
			}
		}
		return $places;
	}
}
