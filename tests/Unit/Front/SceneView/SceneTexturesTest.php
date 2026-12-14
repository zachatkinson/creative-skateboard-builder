<?php
/**
 * The 3D view's scene with its textures and its parts' colours.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front\SceneView;

use CreativeBranding\SkateboardBuilder\Domain\Scene\PartColour;
use CreativeBranding\SkateboardBuilder\Front\SceneView\SceneTextures;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakeComposedLayers;
use CreativeBranding\SkateboardBuilder\Tests\Support\Fakes\FakePartColours;
use PHPUnit\Framework\TestCase;

/**
 * L3-3 and L3-4 (D-1953): a part is asked for its colour only by its ID, and a baseplate is made raw metal only where
 * the trucks have one. SceneViewTest has the scene as the domain gives it; this, the scene a part of which is missing.
 */
final class SceneTexturesTest extends TestCase {

	/**
	 * The scene with these parts, and nothing drawn.
	 *
	 * @param array<string, mixed> $parts The trucks, the bolts and the bearings.
	 * @return array<string, mixed>
	 */
	private static function onto( array $parts, FakePartColours $colours ): array {
		$scene = $parts + array(
			'deck'     => array(),
			'wheels'   => null,
			'grip'     => null,
			'trucks'   => null,
			'bolts'    => null,
			'bearings' => null,
		);
		return ( new SceneTextures( new FakeComposedLayers(), null, array(), 77, $colours ) )->onto( $scene, array() );
	}

	public function test_a_part_with_no_id_is_not_asked_for_its_colour(): void {
		$colours          = new FakePartColours();
		$colours->colours = array( 501 => array( 'finish' => 'black', 'color' => PartColour::BLACK ) );
		$scene            = self::onto(
			array(
				'bolts'    => array( 'length' => 25 ),
				'bearings' => array( 'part' => 501 ),
			),
			$colours
		);
		self::assertSame( array( 'length' => 25 ), $scene['bolts'] );
		self::assertSame( array( 'part' => 501, 'finish' => 'black', 'color' => PartColour::BLACK ), $scene['bearings'] );
		self::assertSame( array( 501 ), $colours->asked );
	}

	public function test_the_parts_with_an_id_are_primed_together_in_order_before_any_is_asked_for(): void {
		$colours = new FakePartColours();
		self::onto(
			array(
				'trucks'   => array( 'part' => 144 ),
				'bolts'    => array( 'length' => 25 ),
				'bearings' => array( 'part' => 501 ),
			),
			$colours
		);
		self::assertSame( array( array( 'prime', array( 144, 501 ) ), array( 'of', 144 ), array( 'of', 501 ) ), $colours->calls, 'PERF-1 (D-2038): one prime, the parts with an ID alone, before any is asked for' );
	}

	public function test_trucks_with_no_baseplate_are_given_none(): void {
		$colours = new FakePartColours();
		$scene   = self::onto( array( 'trucks' => array( 'part' => 144 ) ), $colours );
		self::assertSame( array( 'part' => 144 ), $scene['trucks'] );
		self::assertNull( self::onto( array(), $colours )['trucks'], 'no trucks, none made' );
		self::assertSame( PartColour::RAW, self::onto( array( 'trucks' => array( 'part' => 144, 'baseplate' => array() ) ), $colours )['trucks']['baseplate']['color'] );
	}
}
