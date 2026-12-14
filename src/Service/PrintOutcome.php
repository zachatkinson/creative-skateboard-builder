<?php
/**
 * How the making of a print file went.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Each outcome of `PrintFiles::make()`, which the order's note says in words (D-2207).
 *
 * @since 1.10.0
 */
enum PrintOutcome: string {

	/**
	 * Made as the settings ask.
	 */
	case Made = 'made';

	/**
	 * Not made: the line is not approved, or is gone.
	 */
	case NotApproved = 'not_approved';

	/**
	 * Not made: the graphic or its file is gone.
	 */
	case Missing = 'missing';

	/**
	 * Not made: the file would be too large to make in memory.
	 */
	case TooLarge = 'too_large';

	/**
	 * Not made: the image could not be read or written.
	 */
	case Failed = 'failed';

	/**
	 * Not made: GD is the image library and the memory has no room for the file (D-2504).
	 */
	case NoMemory = 'no_memory';

	/**
	 * Not made: ImageMagick is the image library and the file, or the graphic on it, is wider or taller than its host
	 * lets an image be (PERF-3, D-3052).
	 */
	case PastSide = 'past_side';

	/**
	 * Not made: ImageMagick is the image library and the file takes more memory and disk to draw than its host lets
	 * it use (D-3052).
	 */
	case PastRoom = 'past_room';

	/**
	 * Not made: the disk would keep less free space than the shop's margin after it (D-2493, D-2550).
	 */
	case NoSpace = 'no_space';
}
