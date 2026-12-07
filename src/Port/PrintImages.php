<?php
/**
 * Makes a graphic's print file.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintLayout;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The print file, made from the original at full resolution as the layout sets it, on white (D-2207).
 *
 * @since 1.10.0
 */
interface PrintImages {

	/**
	 * Make the print file. The colours it was made in, `srgb` or `cmyk`, or null where it was not made.
	 *
	 * @since 1.10.0
	 *
	 * @param string      $from   The original's path.
	 * @param PrintLayout $layout Where the graphic sits, in pixels.
	 * @param string      $to     The file's path.
	 * @param string      $type   `png` or `jpeg`.
	 * @param bool        $cmyk   Whether CMYK is asked for, which only a JPEG made with ImageMagick can be.
	 */
	public function make( string $from, PrintLayout $layout, string $to, string $type, bool $cmyk ): ?string;
}
