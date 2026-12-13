<?php
/**
 * Makes a graphic's print file.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLimits;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The print file, made from the original at full resolution as the layout sets it, on white, in sRGB (D-2207, D-2503).
 *
 * @since 1.10.0
 */
interface PrintImages {

	/**
	 * The most pixels the image library holds at once, where it is held to PHP's memory, as GD is; null where it is not,
	 * as ImageMagick, whose own memory is set from it and spills to disk, or where PHP's memory has no limit (D-2504).
	 *
	 * @since 1.10.0
	 */
	public function room(): ?int;

	/**
	 * The limits the image library draws a file of a type under, where its host sets them apart from PHP's memory, as
	 * ImageMagick's policy does; null where it has none of its own, as GD, which `room()` holds (PERF-3, D-3052).
	 *
	 * @since 1.10.0
	 *
	 * @param string $type `png` or `jpeg`.
	 */
	public function limits( string $type ): ?PrintLimits;

	/**
	 * Make the print file, in sRGB with the sRGB profile embedded (D-2503). Whether it was made.
	 *
	 * @since 1.10.0
	 *
	 * @param string      $from   The original's path.
	 * @param PrintLayout $layout Where the graphic sits, in pixels.
	 * @param string      $to     The file's path.
	 * @param string      $type   `png` or `jpeg`.
	 */
	public function make( string $from, PrintLayout $layout, string $to, string $type ): bool;
}
