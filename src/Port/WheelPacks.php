<?php
/**
 * A wheel pack's four faces.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A pack of four wheels, one product, gives the 3D view a face for each wheel (L3-5, D-1954): from the wheels listed in
 * it, its gallery where it is ticked as mixed, or its featured photo split, in the order `Domain\Scene\PackFaces`
 * decides. A wheel that is no pack gives none, and keeps its own face.
 *
 * @since 1.8.0
 */
interface WheelPacks {

	/**
	 * The product meta that makes a wheel part a pack: `array{wheels: list<int>, mixed: bool}`, up to four wheel
	 * products in order, and the Mixed pack tick. The Part specs panel writes it (L2-3).
	 *
	 * @since 1.8.0
	 */
	public const string META = '_cbuild_pack';

	/**
	 * The pack's four faces in reading order, front left, front right, back left, back right, or none: each its photo's
	 * address at `medium_large`, its box in ten-thousandths of the photo's width (`x`, `w`) and height (`y`, `h`), and
	 * its tread's colour.
	 *
	 * @since 1.8.0
	 *
	 * @param int $part The wheel part's product ID.
	 * @return list<array{url: string, x: int, y: int, w: int, h: int, tread: string}>
	 */
	public function faces( int $part ): array;
}
