<?php
/**
 * Where a graphic's file is stored, by the name it is stored under.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Adapter\UploadsFolder;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Support\GraphicKeys;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use CreativeBranding\SkateboardBuilder\Support\Options;

/**
 * From 1.10.0 a graphic's files are stored under its keyed stem (Routes F7, D-2700). A test that looks at the disk
 * names a file by its token, as the plugin's own code does, and finds it here. `GraphicNamesTest` holds the naming.
 */
trait StoredGraphics {

	/**
	 * The graphics' folder, as the plugin finds it (`UploadsFolder`, TINT-40).
	 */
	protected static function folder(): string {
		return (string) ( UploadsFolder::of( Options::UPLOADS_FOLDER . '/' . GraphicKeys::FOLDER )['dir'] ?? '' );
	}

	/**
	 * Where a file of a graphic uploaded from 1.10.0 is stored, by its name by token.
	 *
	 * @param string $file The file's name by its token.
	 */
	protected static function stored( string $file ): string {
		$key = GraphicNameKey::current();
		return self::folder() . '/' . ( null === $key ? $file : GraphicStem::name( $file, $key ) );
	}

	/**
	 * Delete the graphics' folder, which the database's rollback does not reach.
	 */
	protected static function empty(): void {
		foreach ( glob( self::folder() . '/{,.}[!.]*', GLOB_BRACE ) ?: array() as $file ) {
			wp_delete_file( $file );
		}
		if ( is_dir( self::folder() ) ) {
			rmdir( self::folder() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- The test's own folder, emptied.
		}
	}
}
