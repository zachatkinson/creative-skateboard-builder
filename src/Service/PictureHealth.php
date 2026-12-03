<?php
/**
 * The composed pictures' Site Health code for a picture that could not be drawn.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The code `ComposedPictures::health()` gives, from 1.7.0, when the last picture could not be drawn (S12-2), which
 * Site Health reads. Not on `ComposedPictures` beside the other codes: a request that began on 1.6.0 can hold 1.6.0's
 * `ComposedPictures`, which lacks it (D-1351).
 *
 * @since 1.7.0
 */
final class PictureHealth {

	/**
	 * The last picture could not be drawn.
	 *
	 * @since 1.7.0
	 */
	public const string FAILED = 'pictures_failed';
}
