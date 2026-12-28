<?php
/**
 * The admin kit's scripts and styles, under the name of what they load.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\Form;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * C-61: `Form\Assets` loads the admin kit, but its name clashed with `PartSpecs\Assets`, which imported it as `Kit`.
 * The code is KitAssets; the alias went in 1.12.0 (D-3686).
 */
final class KitAssetsTest extends TestCase {

	public function test_nothing_of_this_release_loads_the_kit_by_the_old_name(): void {
		// Every file of src/, read by SourceCode, comments left out (the 1.11.0 release audit's ALL-K2-26).
		$callers = SourceCode::matching( '/Admin\\\\Form\\\\Assets\b/' );
		self::assertSame( array(), $callers );
	}

	// The 1.14.0 audit's ADM-311: the screen's build and the shared script are read together in one place.
	public function test_the_shared_script_is_read_once(): void {
		self::assertSame( 1, substr_count( \CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode::code( 'src/Admin/Form/KitAssets.php' ), 'BuiltScript::read( self::KIT' ) );
	}
}
