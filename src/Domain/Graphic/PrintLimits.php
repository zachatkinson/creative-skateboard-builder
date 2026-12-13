<?php
/**
 * The limits an image library draws a print file under.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * ImageMagick draws under limits its host sets in a policy file: the most pixels an image may be wide and tall, the
 * pixels of one it keeps in memory, and the bytes of memory and of disk its images may take together. Debian 12 and
 * Ubuntu 24.04 ship ImageMagick 6 held to 16,000 pixels a side, 256 MiB of memory and 1 GiB of disk, and a 600 DPI
 * file of an 8.5 by 32.5 in deck is 19,650 pixels tall: ImageMagick refused it, and the order said only that the
 * server couldn't read the graphic or write the file (the release audit's PERF-3, D-3052). So the job reads the
 * limits first and says which one the file is past.
 *
 * Only what is sure to fail is refused. An image past a side is. For the room, the sheet and the turned graphic are
 * counted, which are both held as one is set on the other, at the fewest bytes a pixel the library's depth gives;
 * an image of more pixels than the area goes to the disk, and all of them must fit the memory and the disk together.
 * A file inside these may still be slow, on the disk, or fail for what else the library holds.
 *
 * @since 1.10.0
 */
final readonly class PrintLimits {

	/**
	 * The deck Site Health asks about, in micrometres: 8.5 by 32.5 in, the longest popsicle deck, which the
	 * benchmarks print (docs/BENCHMARK.md).
	 *
	 * @since 1.10.0
	 */
	public const array DECK = array( 215900, 825500 );

	/**
	 * Constructor.
	 *
	 * @since 1.10.0
	 *
	 * @param int $width  The most pixels an image may be wide.
	 * @param int $height The most it may be tall.
	 * @param int $area   The most pixels of an image kept in memory; a larger one goes to the disk.
	 * @param int $memory The bytes of memory the images may take together.
	 * @param int $disk   The bytes of disk.
	 * @param int $bytes  The fewest bytes the library holds a pixel in.
	 */
	public function __construct( public int $width, public int $height, public int $area, public int $memory, public int $disk, public int $bytes ) {}

	/**
	 * Which limit a layout's file is past, or null where it is inside them all: its sheet and its graphic, turned.
	 *
	 * @since 1.10.0
	 *
	 * @param PrintLayout $layout The file's layout.
	 */
	public function past( PrintLayout $layout ): ?PrintLimit {
		return $this->refuses( array( $layout->width, $layout->height ), $layout->box() );
	}

	/**
	 * Which limit images held together are past, or null where they are inside them all.
	 *
	 * @since 1.10.0
	 *
	 * @param array{0: int, 1: int} ...$images Each image's width and height in pixels.
	 */
	public function refuses( array ...$images ): ?PrintLimit {
		$all  = 0.0;
		$disk = 0.0;
		foreach ( $images as [ $width, $height ] ) {
			if ( $width > $this->width || $height > $this->height ) {
				return PrintLimit::Side;
			}
			$bytes = (float) $width * $height * $this->bytes;
			$all  += $bytes;
			$disk += $width * $height > $this->area ? $bytes : 0.0;
		}
		return $disk > $this->disk || $all > (float) $this->memory + $this->disk ? PrintLimit::Room : null;
	}
}
