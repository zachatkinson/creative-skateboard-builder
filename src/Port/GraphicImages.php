<?php
/**
 * What reads an uploaded image and saves it again.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Port;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicHeader;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicType;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The type is read from the file's content and its size from the image's own header, before it is decoded; an
 * accepted file is decoded and saved again by WordPress's image editor, at full size, which drops anything hidden in
 * it (spec: Your own graphic, Types, Limits and Re-encoding).
 *
 * @since 1.9.0
 */
interface GraphicImages {

	/**
	 * What a file's content and header say of it, nothing decoded.
	 *
	 * @since 1.9.0
	 *
	 * @param string $path The uploaded file.
	 */
	public function header( string $path ): GraphicHeader;

	/**
	 * Whether an image editor on the site can save the type, so a site without one refuses an upload as its own fault,
	 * not the file's (audit UPD-6, D-2277).
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicType $type The type.
	 */
	public function editable( GraphicType $type ): bool;

	/**
	 * Decode the file and save it again, at full size, as its type, with no metadata. Null where the image editor
	 * could not, and then nothing is left at the target. Then a display copy, no more than `GraphicFile::VIEW_SIDE`
	 * on its longest side, at the first of `$views` whose type the editor writes (PERF-3, D-2297); where none can be
	 * saved, none is left, and the print file is shown.
	 *
	 * @since 1.9.0
	 *
	 * @param string                $from  The uploaded file.
	 * @param string                $to    Where the new file goes.
	 * @param GraphicType           $type  Its type.
	 * @param array<string, string> $views Where the display copy may go, by the type it would be, the first wanted first.
	 * @return GraphicHeader|null The saved file's type and size.
	 */
	public function encode( string $from, string $to, GraphicType $type, array $views ): ?GraphicHeader;
}
