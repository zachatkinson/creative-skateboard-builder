<?php
/**
 * The admin kit's scripts and styles, under the name of what they load.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Admin\Form\Assets;
use CreativeBranding\SkateboardBuilder\Admin\Form\KitAssets;
use PHPUnit\Framework\TestCase;

/**
 * C-61: `Form\Assets` loads the admin kit, but its name clashed with `PartSpecs\Assets`, which imported it as `Kit`.
 * The code is KitAssets; from 1.10.0 Assets is its alias, for the update checks that build 1.9.0's services (D-2581).
 */
final class KitAssetsTest extends TestCase {

	public function test_nothing_of_this_release_loads_the_kit_by_the_old_name(): void {
		$callers = array();
		foreach ( new \RecursiveIteratorIterator( new \RecursiveDirectoryIterator( __DIR__ . '/../../../../src', \FilesystemIterator::SKIP_DOTS ) ) as $file ) {
			if ( 'src/Admin/Form/Assets.php' !== substr( str_replace( '\\', '/', (string) $file ), -strlen( 'src/Admin/Form/Assets.php' ) ) && str_contains( (string) file_get_contents( (string) $file ), 'Admin\\Form\\Assets' ) ) {
				$callers[] = basename( (string) $file );
			}
		}
		self::assertSame( array(), $callers );
	}

	// M20's 1.10.0 removals (D-2581): the old name is KitAssets itself, a `class_alias()`, so 1.9.0's container, which
	// lists `Form\Assets` (`services.json`), builds it, and 1.11.0 can delete the file, as `Order\EmailHooks` went (D-1613).
	public function test_the_old_name_is_kit_assets_itself(): void {
		self::assertSame( KitAssets::class, ( new \ReflectionClass( Assets::class ) )->getName() );
		self::assertSame( array( KitAssets::STYLE, KitAssets::SCRIPT ), array( Assets::STYLE, Assets::SCRIPT ) );
	}
}
