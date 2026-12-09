<?php
/**
 * The memory GD needs to make a print file.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function abs;
use function ceil;
use function cos;
use function deg2rad;
use function round;
use function sin;

/**
 * The print file and memory (M20's plan, D-2504): GD holds every image it draws the file from at once, the original
 * decoded, the graphic scaled to its placed size, the same turned where it is turned, and the sheet, each at the bytes
 * a pixel `GdMemory` measured (D-2238). An 8.5 by 32.5 in deck with its 1/8 in bleed at 300 DPI is about 25.8
 * megapixels, so with a 30-megapixel original the job needs about 500 million bytes, past a 256 MB
 * `WP_MAX_MEMORY_LIMIT`. The job asks first, and makes nothing where the memory has no room.
 *
 * @since 1.10.0
 */
final class PrintMemory {

	/**
	 * Bytes in a megabyte, as PHP's memory limit counts them.
	 */
	private const int MEGABYTE = 1048576;

	/**
	 * The pixels GD holds at once to make the file.
	 *
	 * @since 1.10.0
	 *
	 * @param PrintLayout $layout The file's layout.
	 * @param ArtSize     $art    The original's own pixels.
	 */
	public static function pixels( PrintLayout $layout, ArtSize $art ): int {
		$placed = $layout->artWidth * $layout->artHeight;
		return $art->width * $art->height + $placed + self::turned( $layout ) + $layout->width * $layout->height;
	}

	/**
	 * The memory those pixels take, in whole megabytes, rounded up.
	 *
	 * @since 1.10.0
	 *
	 * @param int $pixels The pixels.
	 */
	public static function megabytes( int $pixels ): int {
		return (int) ceil( $pixels * GdMemory::BYTES_PER_PIXEL / self::MEGABYTE );
	}

	/**
	 * The turned copy GD's `imagerotate()` makes, the turned graphic's box, |w cos| + |h sin| by |w sin| + |h cos|,
	 * rounded up; none where the graphic is not turned. Rounded to a millionth first, so a quarter turn's cosine, a
	 * float a hair from nought, adds no pixel.
	 *
	 * @param PrintLayout $layout The file's layout.
	 */
	private static function turned( PrintLayout $layout ): int {
		if ( 0 === $layout->turn % 360 ) {
			return 0;
		}
		$cos = abs( cos( deg2rad( $layout->turn ) ) );
		$sin = abs( sin( deg2rad( $layout->turn ) ) );
		return (int) ceil( round( $layout->artWidth * $cos + $layout->artHeight * $sin, 6 ) ) * (int) ceil( round( $layout->artWidth * $sin + $layout->artHeight * $cos, 6 ) );
	}
}
