<?php
/**
 * The file to serve of a graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which of a graphic's files answers a read, for its owner as for staff (D-2832): asked for the view, the display
 * copy, in the type it was saved as, or the print file where no copy was saved (PERF-3, D-2297); else the print file.
 * The bytes are not read (audit #18, D-2235).
 *
 * @since 1.10.0
 */
final class GraphicServed {

	/**
	 * The graphic, the file to serve of it, its type and its size, or null where no file of it is there.
	 *
	 * @since 1.10.0
	 *
	 * @param Graphic      $graphic The graphic, which the asker may see.
	 * @param GraphicFiles $files   The private folder.
	 * @param bool         $view    Whether the display copy is asked for.
	 * @return array{graphic: Graphic, size: int, file: string, type: string}|null
	 */
	public static function of( Graphic $graphic, GraphicFiles $files, bool $view ): ?array {
		// Where it is asked, the display copy's names first, by the type each is; the print file last, in its own.
		$names   = $view ? $graphic->views() : array();
		$names[] = $graphic->fileName();
		foreach ( $names as $type => $file ) {
			if ( null !== $files->found( $file ) ) {
				return array(
					'graphic' => $graphic,
					'size'    => $files->size( $file ),
					'file'    => $file,
					'type'    => is_string( $type ) ? $type : $graphic->type->value,
				);
			}
		}
		return null;
	}
}
