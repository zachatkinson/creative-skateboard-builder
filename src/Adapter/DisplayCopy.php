<?php
/**
 * A graphic's display copy: its size and its quality.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Support\Cast;
use WP_Image_Editor;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The copy of a shopper's graphic made for a screen, the page's (`WpGraphicImages`) and an email's (`WpMailImages`):
 * no more than a side on its longest side, and a JPEG at the screen's quality, not print's (PERF-3, D-2297). Each class
 * wrote the shrink and its own 80 (the whole read's W3-4, D-3906). A class of its own, as both are shipped classes and
 * may gain no static member (D-1351).
 *
 * @since 1.13.0
 */
final class DisplayCopy {

	/**
	 * The quality a display copy is saved at: the screen, not print (PERF-3, D-2297).
	 *
	 * @since 1.13.0
	 */
	public const int QUALITY = 80;

	/**
	 * Make the editor's image no more than a side on its longest side, keeping its proportions: whether it now is. An
	 * image within the side is left as it is.
	 *
	 * @since 1.13.0
	 *
	 * @param WP_Image_Editor $editor The editor, the image in it.
	 * @param int             $side   The most pixels on the longest side.
	 */
	public static function fitted( WP_Image_Editor $editor, int $side ): bool {
		$size = $editor->get_size();
		$long = max( Cast::int( $size['width'] ?? null ), Cast::int( $size['height'] ?? null ) );
		return $long <= $side || true === $editor->resize( $side, $side, false );
	}
}
