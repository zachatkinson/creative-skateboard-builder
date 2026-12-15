<?php
/**
 * A site as a release before the layer renditions' migration left it, for the tests of the update that makes them.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support;

use CreativeBranding\SkateboardBuilder\Adapter\WpLayerRenditions;
use CreativeBranding\SkateboardBuilder\Support\Options;
use PHPUnit\Framework\Assert;

/**
 * What an earlier release left: no copy of any layer image, one migration not yet run, and its schema version.
 */
final class RenditionsHistory {

	/**
	 * Delete every rendition, mark a migration not run, and set the schema's version back.
	 *
	 * @param string $migration The migration the release had not run.
	 * @param string $version   The release's schema version.
	 */
	public static function leftBefore( string $migration, string $version ): void {
		foreach ( (array) glob( wp_get_upload_dir()['basedir'] . '/' . WpLayerRenditions::FOLDER . '/*' ) as $file ) {
			wp_delete_file( (string) $file );
		}
		$states = get_option( Options::MIGRATIONS );
		Assert::assertIsArray( $states );
		unset( $states[ $migration ] );
		update_option( Options::MIGRATIONS, $states, false );
		update_option( Options::DB_VERSION, $version, true );
	}
}
