<?php
/**
 * Why a wheel's photo gives the 3D view no face, and what fixes it.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Admin\Check;

use CreativeBranding\SkateboardBuilder\Domain\Scene\WheelFace;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Words\PixelWords;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Says `wheel_face_refused`: why the 3D view reads no face from the wheel's featured photo, by the reason's code, and
 * what photo it reads one from (#266, D-2197). A class of its own, as `FindingSentence` shipped in 1.7.0 takes no new
 * static method (D-1351). The codes the adapter gives where the file could not be read are said together.
 *
 * @since 1.9.0
 */
final class FaceSentence {

	/**
	 * The side of the largest square photo the 3D view reads: the adapter's `PixelCap::MOST` is its square, which the
	 * admin may not read (deptrac), so `CountsInWordsTest` holds the two equal (the 1.13.0 release audit's ADM-3,
	 * D-3895).
	 */
	private const int SIDE = 4096;

	/**
	 * The finding as a sentence.
	 *
	 * @since 1.9.0
	 *
	 * @param CheckFinding $finding The finding.
	 */
	public static function of( CheckFinding $finding ): string {
		return match ( $finding->values['why'] ?? '' ) {
			WheelFace::NOT_SQUARE => __( 'Its photo is not square, so the 3D view draws the wheel with a plain face. Give it a square photo of the wheel, face-on, on white or a clear background.', 'creative-skateboard-builder' ),
			WheelFace::NO_PLAIN_BACKGROUND => __( 'Its photo\'s corners are not white or clear, so the 3D view draws the wheel with a plain face. Give it a photo of the wheel on white or a clear background.', 'creative-skateboard-builder' ),
			WheelFace::TOO_SMALL => __( 'The 3D view finds no wheel filling half of its photo, so it draws the wheel with a plain face. Crop the photo close round the wheel. For a white wheel, use a photo on a clear background.', 'creative-skateboard-builder' ),
			WheelFace::NOT_FACE_ON => __( 'The wheel in its photo is seen at an angle, so the 3D view draws it with a plain face. Give it a photo taken straight at the wheel\'s face.', 'creative-skateboard-builder' ),
			WheelFace::NOT_CENTRED => __( 'The wheel is off centre in its photo, so the 3D view draws it with a plain face. Crop the photo with the wheel in its middle.', 'creative-skateboard-builder' ),
			WheelFace::NOT_ONE_WHEEL => __( 'Its photo shows more than one wheel, or something that is not round, so the 3D view draws the wheel with a plain face. Give it a photo of one wheel, face-on.', 'creative-skateboard-builder' ),
			/* translators: %s: the largest photo it reads, its width by its height in pixels. */
			default => sprintf( __( 'The 3D view could not read its photo\'s file, so it draws the wheel with a plain face. Upload the photo again, no larger than %s.', 'creative-skateboard-builder' ), PixelWords::by( self::SIDE, self::SIDE ) ),
		};
	}
}
