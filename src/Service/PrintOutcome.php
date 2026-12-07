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
	 * Made, in sRGB, as CMYK could not be made here.
	 */
	case MadeInSrgb = 'made_in_srgb';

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
}
