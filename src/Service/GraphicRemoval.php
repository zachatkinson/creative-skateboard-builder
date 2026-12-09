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
use CreativeBranding\SkateboardBuilder\Port\Logger;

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
	 * @param GraphicStore $store  The records.
	 * @param GraphicFiles $files  The private folder.
	 * @param Logger       $logger Where a file that could not be deleted is said, once an hour.
	 */
	public function __construct( private GraphicStore $store, private GraphicFiles $files, private Logger $logger ) {}

	/**
	 * Delete a graphic. Its files go first, the original, its display copy (D-2297) and from 1.10.0 the print file made
	 * for its order (D-2207), so a record is never left pointing at nothing but for a moment. Where a file can't be deleted, as when the host refuses, the record is kept,
	 * so the retention, the eraser and the export still find it and the next run tries again, and the shop is told in
	 * the log by the type alone (audit UPD-4, D-2271). Whether it was deleted.
	 *
	 * @since 1.9.0
	 *
	 * @param Graphic $graphic The graphic.
	 */
	public function remove( Graphic $graphic ): bool {
		$kept = false;
		// The print file in whichever type it was made.
		foreach ( array( ...$graphic->files(), ...PrintFile::names( $graphic->token ) ) as $file ) {
			$kept = ! $this->files->delete( $file ) || $kept;
		}
		if ( $kept ) {
			$this->logger->hourly( 'graphic_not_deleted', Logger::ERROR, 'A shopper\'s graphic was kept: its file could not be deleted.', array( 'type' => $graphic->type->value ) );
			return false;
		}
		$this->store->remove( $graphic->token );
		return true;
	}
}
