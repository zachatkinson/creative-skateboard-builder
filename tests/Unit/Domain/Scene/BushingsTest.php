<?php
/**
 * Bushings.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Scene;

use CreativeBranding\SkateboardBuilder\Domain\Scene\Bushings;
use CreativeBranding\SkateboardBuilder\Domain\Spec\BushingColour;
use PHPUnit\Framework\TestCase;

/**
 * M18's plan (m18-notes, 3D realism 2; D-2011): the trucks' bushings drawn in the colour their `bushing_colour` spec
 * names, the domain's colour for each, and none where the trucks give none, so the view keeps its usual urethane.
 */
final class BushingsTest extends TestCase {

	public function test_each_colour_is_drawn_in_its_own_shade_and_no_two_alike(): void {
		$shades = array();
		foreach ( BushingColour::cases() as $colour ) {
			$shade = (string) Bushings::of( array( 'bushing_colour' => $colour->value ) )['color'];
			self::assertMatchesRegularExpression( '/^#[0-9a-f]{6}$/', $shade, $colour->value );
			$shades[] = $shade;
		}
		self::assertSame( $shades, array_values( array_unique( $shades ) ), 'ten shades' );
		self::assertSame( '#c8312f', Bushings::of( array( 'bushing_colour' => BushingColour::Red->value ) )['color'] );
		self::assertSame( '#2b2b2e', Bushings::of( array( 'bushing_colour' => BushingColour::Black->value ) )['color'] );
		self::assertSame( '#eeeae0', Bushings::of( array( 'bushing_colour' => BushingColour::White->value ) )['color'] );
	}

	public function test_the_scenes_bushings_are_the_trucks_colour_or_none(): void {
		self::assertSame( array( 'color' => '#2f6cc8' ), Bushings::of( array( 'bushing_colour' => 'blue' ) ) );
		self::assertSame( array( 'color' => '#2f6cc8' ), Bushings::of( array(), array( 'bushing_colour' => 'Blue' ) ), 'a variation takes its parent\'s' );
		self::assertSame( array( 'color' => null ), Bushings::of( array( 'bushing_colour' => 'teal' ) ), 'none it reads' );
		self::assertSame( array( 'color' => null ), Bushings::of( array() ) );
	}
}
