<?php
/**
 * A signed-in shopper's graphics, for WordPress's privacy tools.
 *
 * @package CreativeBranding\SkateboardBuilder
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Service;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\Graphic;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicOwner;
use CreativeBranding\SkateboardBuilder\Port\GraphicFiles;
use CreativeBranding\SkateboardBuilder\Port\GraphicStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The exporter lists a signed-in shopper's graphics, and the eraser and a deleted account delete those no order holds
 * (spec: Your own graphic, Privacy tools). One an order holds is the order's, kept on its retention, as WooCommerce
 * keeps the order itself (D-2103). A guest's graphics have no account to find them by, and end on the retention.
 *
 * @since 1.9.0
 */
final class GraphicPrivacy {

	/**
	 * Constructor.
	 *
	 * @since 1.9.0
	 *
	 * @param GraphicStore   $store   The records.
	 * @param GraphicRemoval $removal Deletes one.
	 * @param GraphicFiles   $files   The private folder, where the export finds each image (audit #7, D-2225).
	 */
	public function __construct( private GraphicStore $store, private GraphicRemoval $removal, private GraphicFiles $files ) {}

	/**
	 * A user's graphics, the oldest first.
	 *
	 * @since 1.9.0
	 *
	 * @param int $user The user's ID.
	 * @return list<Graphic>
	 */
	public function of( int $user ): array {
		return $user > 0 ? $this->store->ofOwner( GraphicOwner::signedIn( $user )->key ) : array();
	}

	/**
	 * A user's images, for the export's archive: each file's name, and where it is, for those still there.
	 *
	 * @since 1.9.0
	 *
	 * @param int $user The user's ID.
	 * @return array<string, string>
	 */
	public function files( int $user ): array {
		$files = array();
		foreach ( $this->of( $user ) as $graphic ) {
			$path = $this->files->found( $graphic->fileName() );
			if ( null !== $path ) {
				$files[ $graphic->fileName() ] = $path;
			}
		}
		return $files;
	}

	/**
	 * Delete a user's graphics that no order holds.
	 *
	 * @since 1.9.0
	 *
	 * @param int $user The user's ID.
	 * @return array{removed: int, kept: int, failed: int} How many were deleted, how many an order holds, and how many
	 *                                                    are kept because their file could not be deleted (D-2271).
	 */
	public function erase( int $user ): array {
		$removed = 0;
		$kept    = 0;
		$failed  = 0;
		foreach ( $this->of( $user ) as $graphic ) {
			if ( $graphic->ordered() ) {
				++$kept;
			} elseif ( $this->removal->remove( $graphic ) ) {
				++$removed;
			} else {
				++$failed;
			}
		}
		return compact( 'removed', 'kept', 'failed' );
	}
}
