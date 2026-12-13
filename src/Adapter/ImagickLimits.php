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
	 * The limits now. A limit no policy sets is ImageMagick's largest number, past a whole number's range, and is read
	 * as the largest whole number. A pixel is counted at four channels of the build's depth, the fewest bytes it is
	 * held in: an HDRI build holds more.
	 *
	 * @since 1.10.0
	 */
	public static function read(): PrintLimits {
		return new PrintLimits(
			self::whole( Imagick::getResourceLimit( Imagick::RESOURCETYPE_WIDTH ) ),
			self::whole( Imagick::getResourceLimit( Imagick::RESOURCETYPE_HEIGHT ) ),
			self::whole( Imagick::getResourceLimit( Imagick::RESOURCETYPE_AREA ) ),
			self::whole( Imagick::getResourceLimit( Imagick::RESOURCETYPE_MEMORY ) ),
			self::whole( Imagick::getResourceLimit( Imagick::RESOURCETYPE_DISK ) ),
			intdiv( Imagick::getQuantumDepth()['quantumDepthLong'], 2 )
		);
	}

	/**
	 * One limit, as a whole number.
	 *
	 * @param int|float $limit What `Imagick::getResourceLimit()` answered.
	 */
	private static function whole( int|float $limit ): int {
		return $limit < 0 || $limit >= PHP_INT_MAX ? PHP_INT_MAX : (int) $limit;
	}
}
