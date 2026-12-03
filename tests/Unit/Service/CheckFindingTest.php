<?php
/**
 * A finding of the Catalogue check.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Service;

use CreativeBranding\SkateboardBuilder\Service\CatalogueCheck;
use CreativeBranding\SkateboardBuilder\Service\CheckFinding;
use CreativeBranding\SkateboardBuilder\Service\FindingParts;
use CreativeBranding\SkateboardBuilder\Service\SceneOnly;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

/**
 * The cohesion review's C-51: Site Health and the Catalogue check read a size only the 3D view assumes, and count the
 * parts findings are about, in one place.
 */
#[CoversClass( CheckFinding::class )]
#[CoversClass( SceneOnly::class )]
final class CheckFindingTest extends TestCase {

	public function test_only_an_assumed_size_noted_for_the_3d_view_is_scene_only(): void {
		$scene = array( 'note' => CatalogueCheck::SCENE_ASSUMED );
		self::assertTrue( SceneOnly::is( new CheckFinding( CatalogueCheck::ASSUMED, 1, values: $scene ) ) );
		self::assertFalse( SceneOnly::is( new CheckFinding( CatalogueCheck::ASSUMED, 1 ) ), 'assumed for the fit' );
		self::assertFalse( SceneOnly::is( new CheckFinding( CatalogueCheck::LAYER_MISSING, 1, values: $scene ) ), 'another code' );
	}

	public function test_parts_are_counted_once_however_many_slots_they_are_found_in(): void {
		self::assertSame( 0, FindingParts::count( array() ) );
		self::assertSame(
			2,
			FindingParts::count(
				array(
					new CheckFinding( CatalogueCheck::LAYER_MISSING, 10, 7, 'deck' ),
					new CheckFinding( CatalogueCheck::LAYER_MISSING, 10, 8, 'deck' ),
					new CheckFinding( CatalogueCheck::LAYER_MISSING, 11, 7, 'wheels' ),
				)
			)
		);
	}
}
