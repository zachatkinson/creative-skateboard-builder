<?php
/**
 * What the tests that compose a build's picture share: the picture jobs unscheduled and the picture files deleted.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Adapter\WpPictureFiles;
use CreativeBranding\SkateboardBuilder\Support\Options;

/**
 * For an integration test whose builds' pictures are composed.
 */
trait ComposesPictures {

	/**
	 * The files in the pictures' folder, with their paths.
	 *
	 * @return list<string>
	 */
	private static function pictureFiles(): array {
		return array_map( 'strval', (array) glob( wp_get_upload_dir()['basedir'] . '/' . WpPictureFiles::FOLDER . '/*' ) );
	}

	/**
	 * Unschedules the picture jobs and deletes every picture file, so a test leaves none for the next.
	 */
	private static function clearPictures(): void {
		as_unschedule_all_actions( Options::JOB_COMPOSE_PICTURE, array(), Options::QUEUE_GROUP );
		as_unschedule_all_actions( Options::JOB_PRUNE_PICTURES, array(), Options::QUEUE_GROUP );
		foreach ( self::pictureFiles() as $file ) {
			wp_delete_file( $file );
		}
	}
}
