<?php
/**
 * The 3D view's scene, in the route's shape.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Domain\Scene\SceneShape;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Front\SceneView\SceneContract;
use PHPUnit\Framework\TestCase;

/**
 * The 1.6.0 audit's S1-8 (D-1123): the edge writes the domain's SceneShape in `schema/state.json`'s shape, with the
 * textures and colours empty for SceneView to fill. Kept out of the domain's own tests, which load no edge class.
 */
final class SceneContractTest extends TestCase {

	public function test_the_shape_is_written_with_empty_textures_and_colours_and_nothing_else_changed(): void {
		$deck   = array( 'part' => 101, 'width' => 209550 );
		$trucks = array( 'part' => 144, 'axle' => 209550 );
		$wheels = array( 'part' => 302, 'diameter' => 54000, 'width' => 32000, 'contact' => 20000, 'places' => array( array( 1, 2, 3 ) ) );
		$scene  = SceneContract::of( new SceneShape( array( SpecKey::WheelWidth ), $deck, $trucks, $wheels, null, null, 606 ) );
		self::assertSame( array( 'assumed', 'deck', 'trucks', 'wheels', 'risers', 'bolts', 'grip' ), array_keys( $scene ) );
		self::assertSame( array( 'wheel_width' ), $scene['assumed'] );
		self::assertSame( $deck + array( 'texture' => array( 'top' => null, 'bottom' => null ) ), $scene['deck'] );
		self::assertSame( $trucks + array( 'color' => null ), $scene['trucks'] );
		self::assertSame( array( 'part' => 302, 'diameter' => 54000, 'width' => 32000, 'contact' => 20000, 'texture' => null, 'color' => null, 'places' => array( array( 1, 2, 3 ) ) ), $scene['wheels'] );
		self::assertSame( array( 'part' => 606, 'texture' => null ), $scene['grip'] );
		self::assertNull( $scene['risers'] );
		self::assertNull( $scene['bolts'] );
		self::assertNull( SceneContract::of( new SceneShape( array(), $deck, null, null, null, null, null ) )['grip'] );
	}
}
