<?php
/**
 * Deleting a shopper's graphic.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\PrintFile;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Deletes a graphic's file and then its record, the one way every path deletes one: a replaced upload, the shopper's
 * own delete, the retention, the eraser and a deleted account (spec: Your own graphic).
 *
 * @since 1.9.0
 */
final class GraphicRemoval {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicStore $store The records.
	 * @param GraphicFiles $files The private folder.
	 */
	public function __construct( private GraphicStore $store, private GraphicFiles $files ) {}

	/**
	 * Delete a graphic. The file goes first, so a record is never left pointing at nothing but for a moment.
	 *
	 * @since 1.9.0
	 *
	 * @param Graphic $graphic The graphic.
	 */
	public function remove( Graphic $graphic ): void {
		$this->files->delete( $graphic->fileName() );
		// From 1.10.0 its print file goes with it, in whichever type it was made (D-2207).
		foreach ( PrintFile::names( $graphic->token ) as $print ) {
			$this->files->delete( $print );
		}
		$this->store->remove( $graphic->token );
	}
}
