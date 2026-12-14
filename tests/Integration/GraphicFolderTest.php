<?php
/**
 * The graphics' folder refuses a name with a path in it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Integration;

use CreativeBranding\SkateboardBuilder\Adapter\GraphicFolder;
use CreativeBranding\SkateboardBuilder\Tests\Support\IntegrationTestCase;

/**
 * A4's routes audit, F4 (D-2710): every caller names a file by a name of its own making, but the folder is the boundary,
 * so a name that climbs out of it is refused there too, whether it is written, found or sent.
 */
final class GraphicFolderTest extends IntegrationTestCase {

	public function test_a_name_with_a_path_in_it_is_no_file_of_the_folders(): void {
		$folder = new GraphicFolder( ob_get_level() );
		foreach ( array( '../a.png', '../../wp-config.php', '..', 'sub/a.png', '/etc/passwd' ) as $name ) {
			self::assertNull( $folder->path( $name ), 'written: ' . $name );
			self::assertNull( $folder->found( $name ), 'found: ' . $name );
			self::assertFalse( $folder->send( $name ), 'sent: ' . $name );
		}
		self::assertNotNull( $folder->path( '0123456789abcdef0123456789abcdef.png' ), 'a name of the folder\'s own is written' );
	}
}
