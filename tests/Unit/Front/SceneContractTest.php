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
		$wheels = array( 'part' => 302, 'diameter' => 54000, 'width' => 32000, 'contact' => 20000, 'places' => array( array( 1, 2, 3 ) ) );
		$trucks = array( 'part' => 144, 'axle' => 209550, 'baseplate' => array( 'length' => 76200, 'width' => 63500 ) );
		$bolts  = array( 'part' => 601, 'length' => 25400, 'points' => array() );
		$scene  = SceneContract::of( new SceneShape( array( SpecKey::WheelWidth ), $deck, $trucks, $wheels, null, $bolts, 606, 501 ) );
		self::assertSame( array( 'assumed', 'deck', 'trucks', 'wheels', 'risers', 'bolts', 'grip', 'bearings' ), array_keys( $scene ) );
		self::assertSame( array( 'wheel_width' ), $scene['assumed'] );
		// From 1.9.0 the shopper's graphic, none until SceneView's caller puts it on (D-2162).
		self::assertSame( $deck + array( 'texture' => array( 'top' => null, 'bottom' => null ), 'art' => null ), $scene['deck'] );
		// L3-3 (D-1953): the hanger's colour and finish, the baseplate's colour, the bolts' and the bearings', empty;
		// from D-2011 the bushings' too.
		self::assertSame( array( 'part' => 144, 'axle' => 209550, 'baseplate' => array( 'length' => 76200, 'width' => 63500, 'color' => null ), 'color' => null, 'finish' => null, 'bushings' => array( 'color' => null ) ), $scene['trucks'] );
		self::assertSame( $bolts + array( 'color' => null, 'finish' => null ), $scene['bolts'] );
		self::assertSame( array( 'part' => 501, 'color' => null, 'finish' => null ), $scene['bearings'] );
		self::assertSame( array( 'part' => 302, 'diameter' => 54000, 'width' => 32000, 'contact' => 20000, 'texture' => null, 'color' => null, 'places' => array( array( 1, 2, 3 ) ), 'faces' => array() ), $scene['wheels'], 'a pack\'s faces, from 1.8.0 (L3-5, D-1954): none' );
		self::assertSame( array( 'part' => 606, 'texture' => null ), $scene['grip'] );
		self::assertNull( $scene['risers'] );
		$none = SceneContract::of( new SceneShape( array(), $deck, null, null, null, null, null ) );
		self::assertSame( array( null, null, null, null ), array( $none['grip'], $none['trucks'], $none['bolts'], $none['bearings'] ) );
	}
}
