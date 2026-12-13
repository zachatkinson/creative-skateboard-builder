<?php
/**
 * The limits ImageMagick draws under on this host.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimits;
use Imagick;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ImageMagick's resource limits as its policy file and its build set them, read before a print file is drawn, so a
 * file past one is refused by name and not by an exception that says nothing (the release audit's PERF-3, D-3052).
 *
 * @since 1.10.0
 */
final class ImagickLimits {

	/**
	 * The limits now, read as `PrintLimits::given()` reads what ImageMagick answers.
	 *
	 * @since 1.10.0
	 */
	public static function read(): PrintLimits {
		return PrintLimits::given(
			Imagick::getResourceLimit( Imagick::RESOURCETYPE_WIDTH ),
			Imagick::getResourceLimit( Imagick::RESOURCETYPE_HEIGHT ),
			Imagick::getResourceLimit( Imagick::RESOURCETYPE_AREA ),
			Imagick::getResourceLimit( Imagick::RESOURCETYPE_MEMORY ),
			Imagick::getResourceLimit( Imagick::RESOURCETYPE_DISK ),
			Imagick::getQuantumDepth()['quantumDepthLong']
		);
	}
}
