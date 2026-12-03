<?php
/**
 * The wheels' outer faces, from their photos.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The 3D view draws a wheel's outer face from the wheel's featured photo, where the domain reads it as one wheel seen
 * face-on (Domain\Scene\WheelFace). The photo is read once for each file it is, and the answer kept.
 *
 * @since 1.5.0
 */
interface WheelFaces {

	/**
	 * A wheel part's face: its photo's address, the face's box in ten-thousandths of the photo's sides and the tread's
	 * colour. Where the photo gives none, why: `Domain\Scene\WheelFace`'s code, or the adapter's where the file could
	 * not be read, so the Catalogue check can say it (from 1.7.0, S1-11, D-1124). Null where the part has no photo.
	 *
	 * @since 1.5.0
	 *
	 * @param int $part The wheel part's product ID.
	 * @return array{url: string, x: int, y: int, size: int, tread: string}|array{refused: string}|null
	 */
	public function of( int $part ): ?array;
}
