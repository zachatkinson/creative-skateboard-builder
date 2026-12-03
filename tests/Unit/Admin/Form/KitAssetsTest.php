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
 * The code is KitAssets; Assets keeps its public members for 1.6.0's screens, which call them in the update's request
 * (D-208, D-1450), each a call to KitAssets.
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

	public function test_the_old_name_keeps_its_handles_and_holds_no_code_of_its_own(): void {
		self::assertSame( array( KitAssets::STYLE, KitAssets::SCRIPT ), array( Assets::STYLE, Assets::SCRIPT ) );
		$class = new \ReflectionClass( Assets::class );
		self::assertSame( array( 'STYLE', 'SCRIPT' ), array_keys( $class->getConstants() ) );
		$methods = array_map( static fn( \ReflectionMethod $method ): string => $method->getName(), $class->getMethods() );
		self::assertSame( array( 'enqueue', 'later', 'addresses' ), $methods, 'the three 1.6.0 calls, each passed on' );
	}
}
