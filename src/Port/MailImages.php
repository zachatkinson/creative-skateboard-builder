<?php
/**
 * What makes an email's copy of a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * An order's email carries the shopper's graphic inline (D-2816). Its display copy is WebP where the image editor
 * writes it (D-2297), which Outlook for Windows desktop doesn't show, so the email's part is made from it in the
 * graphic's own type, PNG or JPEG, as the mail is sent, and kept nowhere (#336, D-3273).
 *
 * @since 1.11.0
 */
interface MailImages {

	/**
	 * The longest side of the email's copy, in pixels: twice the largest box an email draws the graphic in, 300 CSS
	 * pixels (`CustomerOrderHooks`), for a sharp screen.
	 *
	 * @since 1.11.0
	 */
	public const int SIDE = 600;

	/**
	 * The image at a path, no more than `SIDE` on its longest side, saved as a type: its bytes, or null where the image
	 * editor could not. Nothing is left on the disk.
	 *
	 * @since 1.11.0
	 *
	 * @param string      $path The image, a file the graphics' folder found.
	 * @param GraphicType $type The type to save it as.
	 */
	public function copy( string $path, GraphicType $type ): ?string;
}
