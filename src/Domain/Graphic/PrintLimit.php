<?php
/**
 * Which of an image library's limits a print file is past.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Domain\Graphic;

/**
 * What `PrintLimits::past()` answers (the release audit's PERF-3, D-3052).
 *
 * @since 1.10.0
 */
enum PrintLimit {

	/**
	 * An image is wider or taller than the library takes.
	 */
	case Side;

	/**
	 * The images take more than the library's memory and disk hold.
	 */
	case Room;
}
