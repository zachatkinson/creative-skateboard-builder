<?php
/**
 * Whether an entry of the graphics' folder is a graphic's file older than a moment.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use SplFileInfo;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one test of which files of the graphics' folder are old: a file, named as a graphic's, last written before the
 * moment. `GraphicFolder::older()` and `GraphicFolderWalk` both ask it, where each held a copy, one the negation of the
 * other (the 1.11.0 audit's ALL-E-3, D-3404). A class of its own, since both are shipped classes (D-1351).
 *
 * @since 1.11.0
 */
final class OldGraphicFile {

	/**
	 * Whether the entry is a graphic's file last written before the moment.
	 *
	 * @since 1.11.0
	 *
	 * @param SplFileInfo $entry  The folder's entry.
	 * @param int         $before The moment, as a UTC timestamp.
	 */
	public static function is( SplFileInfo $entry, int $before ): bool {
		return $entry->isFile() && null !== GraphicToken::ofFile( $entry->getFilename() ) && $entry->getMTime() < $before;
	}
}
