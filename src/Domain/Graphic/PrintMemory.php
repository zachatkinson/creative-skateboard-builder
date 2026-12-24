<?php
/**
 * The memory GD needs to make a print file.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function ceil;
use function max;

/**
 * The print file and memory (M20's plan, D-2504): GD holds every image it draws the file from at once, the original
 * decoded, the graphic scaled to its placed size, the same turned where it is turned, and the sheet, each at the bytes
 * a pixel `GdMemory` measured (D-2238). An 8.5 by 32.5 in deck with its 1/8 in bleed at 300 DPI is about 25.8
 * megapixels, so a 30-megapixel original placed across it at about 21.7 megapixels needs 30 + 21.7 + 25.8 megapixels
 * at 9 bytes each, about 700 million bytes, past a 256 MB `WP_MAX_MEMORY_LIMIT`. The job asks first, and makes nothing where the memory has no room.
 *
 * Since 1.11.0 it asks by the turn (D-3177): an unturned graphic is resampled straight onto the sheet (D-3061), so GD
 * holds the original and the sheet, or the sheet and the PNG writer's rows, and the job asks for that lower figure.
 *
 * @since 1.10.0
 */
final class PrintMemory {

	/**
	 * The bytes a pixel of a GD image takes in PHP's memory: four for its colour and its row's own allocation, 4.4 to
	 * 4.7 as measured on 12 December 2026 (D-3061).
	 */
	private const int IMAGE = 5;

	/**
	 * The bytes a pixel GD's PNG writer holds beside the image while it writes it: its red, green and blue (D-3061).
	 */
	private const int ROWS = 3;

	/**
	 * The pixels GD holds at once to make the file.
	 *
	 * @since 1.10.0
	 *
	 * @param PrintLayout $layout The file's layout.
	 * @param ArtSize     $art    The original's own pixels.
	 */
	public static function pixels( PrintLayout $layout, ArtSize $art ): int {
		$sheet    = $layout->width * $layout->height;
		$original = $art->width * $art->height;
		if ( Upright::is( $layout->turn ) ) {
			// Drawn straight onto the sheet (D-3061, D-3177): the two images at GD's own bytes a pixel, or the sheet and
			// the rows its PNG writer holds, said at the nine bytes a pixel the room is counted in.
			$bytes = max( ( $original + $sheet ) * self::IMAGE, $sheet * ( self::IMAGE + self::ROWS ) );
			return (int) ceil( $bytes / GdMemory::BYTES_PER_PIXEL );
		}
		return $original + $layout->artWidth * $layout->artHeight + self::turned( $layout ) + $sheet;
	}

	/**
	 * The memory those pixels take, in whole megabytes, rounded up.
	 *
	 * @since 1.10.0
	 *
	 * @param int $pixels The pixels.
	 */
	public static function megabytes( int $pixels ): int {
		return (int) ceil( $pixels * GdMemory::BYTES_PER_PIXEL / UploadLimits::MEGABYTE );
	}

	/**
	 * The turned copy GD's `imagerotate()` makes, the turned graphic's box (`PrintLayout::box()`).
	 *
	 * @param PrintLayout $layout The file's layout, its graphic turned.
	 */
	private static function turned( PrintLayout $layout ): int {
		[ $across, $down ] = $layout->box();
		return $across * $down;
	}
}
