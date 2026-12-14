<?php
/**
 * Every old file of the graphics' private folder, a batch at a time.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Adapter;

use Closure;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicToken;
use CreativeBranding\SkateboardBuilder\Port\OldGraphicFiles;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\Options;
use DirectoryIterator;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * One pass of the folder `GraphicFolder` keeps, by a directory iterator, holding one batch of names at a time, so a
 * folder of any size is read whole in a fixed memory (the release audit's UPD-2, D-2836). A class of its own, since
 * `GraphicFolder` is 1.9.0's (D-1351).
 *
 * @since 1.10.0
 */
final class GraphicFolderWalk implements OldGraphicFiles {

	/**
	 * {@inheritDoc}
	 *
	 * @since 1.10.0
	 *
	 * @param int                         $before The moment, as a UTC timestamp.
	 * @param int                         $size   How many names a batch holds at most.
	 * @param Closure(list<string>): bool $each   Takes a batch; false stops the walk.
	 */
	public function each( int $before, int $size, Closure $each ): void {
		$folder = UploadsFolder::of( Options::UPLOADS_FOLDER . '/' . GraphicKeys::FOLDER )['dir'] ?? null;
		if ( null === $folder || ! is_dir( $folder ) || $size < 1 ) {
			return;
		}
		$names = array();
		foreach ( new DirectoryIterator( $folder ) as $entry ) {
			if ( ! $entry->isFile() || null === GraphicToken::ofFile( $entry->getFilename() ) || $entry->getMTime() >= $before ) {
				continue;
			}
			$names[] = $entry->getFilename();
			if ( count( $names ) < $size ) {
				continue;
			}
			if ( ! $each( $names ) ) {
				return;
			}
			$names = array();
		}
		if ( array() !== $names ) {
			$each( $names );
		}
	}
}
