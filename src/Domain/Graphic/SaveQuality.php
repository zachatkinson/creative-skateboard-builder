<?php
/**
 * The quality a shopper's JPEG is saved again at.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

use function max;
use function min;

/**
 * A JPEG is saved again at the quality it was sent at, as ImageMagick estimates it from the file's quantization tables,
 * never above 92 and never below 70 (D-3081). Saving a phone's photo of 80 to 90 at a fixed 92 made it larger with no
 * detail gained: the detail its own quality dropped does not come back, and a file of 5.1 MB came out at over 10 MB
 * (D-2959). Above 92 the print gains nothing a deck's ink shows; below 70 an estimate is more likely a damaged table
 * than a choice, and 70 still keeps the file under what a print at 92 would take. An estimate of none, 0 as ImageMagick
 * answers where it read no tables, is not known, and is saved at 92 as GD, which reads none, saves it.
 *
 * @since 1.10.0
 */
final class SaveQuality {

	/**
	 * The most a JPEG is saved at, and what one whose quality is not known is saved at.
	 *
	 * @since 1.10.0
	 */
	public const int MOST = 92;

	/**
	 * The least a JPEG is saved at.
	 *
	 * @since 1.10.0
	 */
	private const int LEAST = 70;

	/**
	 * The quality to save at, from the one estimated.
	 *
	 * @since 1.10.0
	 *
	 * @param int $estimate The source's quality, 1 to 100; 0 or less where none was read.
	 */
	public static function from( int $estimate ): int {
		// None read. One past 100 needs no case of its own: it is saved at the most, as one at 93 is.
		if ( $estimate < 1 ) {
			return self::MOST;
		}
		return min( self::MOST, max( self::LEAST, $estimate ) );
	}
}
