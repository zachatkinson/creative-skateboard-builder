<?php
/**
 * TurnedReach::held(): the one clamp of the overlap rule and Fill to edges.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\TurnedReach;
use PHPUnit\Framework\TestCase;

/**
 * The 1.15.0 audit's P-3 (D-4258): `Covering::kept()` and `Filling::from()` each held a middle in the box about the
 * deck's middle whose sides run along the graphic's own; the clamp has one home.
 */
final class TurnedReachTest extends TestCase {

	public function test_a_middle_in_the_box_or_within_its_slack_is_held(): void {
		[ $side, $down ] = TurnedReach::sides( 0 );
		self::assertNull( TurnedReach::held( 10.0, -20.0, $side, $down, 10.0, 20.0 ) );
		self::assertNull( TurnedReach::held( 11.5, -21.5, $side, $down, 10.0, 20.0 ), 'the slack, on both sides' );
		self::assertSame( array( 10.0, -20.0 ), TurnedReach::held( 11.6, -20.0, $side, $down, 10.0, 20.0 ), 'just past it' );
		self::assertSame( array( 3.0, 20.0 ), TurnedReach::held( 3.0, 21.6, $side, $down, 10.0, 20.0 ), 'just past it along' );
	}

	public function test_a_middle_past_the_box_is_brought_back_along_each_side_alone(): void {
		[ $side, $down ] = TurnedReach::sides( 0 );
		self::assertSame( array( 10.0, 5.0 ), TurnedReach::held( 30.0, 5.0, $side, $down, 10.0, 20.0 ), 'across alone' );
		self::assertSame( array( -10.0, -20.0 ), TurnedReach::held( -30.0, -50.0, $side, $down, 10.0, 20.0 ), 'both ways' );
		self::assertSame( array( 3.0, 20.0 ), TurnedReach::held( 3.0, 25.0, $side, $down, 10.0, 20.0 ), 'along alone' );
	}

	public function test_a_turned_box_brings_it_back_along_the_graphics_own_sides(): void {
		[ $side, $down ] = TurnedReach::sides( 90 );
		// Turned a quarter, the graphic's width runs along the deck: 30 along is 30 along its width, held at 10.
		$back = TurnedReach::held( 0.0, 30.0, $side, $down, 10.0, 20.0 );
		self::assertNotNull( $back );
		self::assertEqualsWithDelta( 0.0, $back[0], 1e-9 );
		self::assertEqualsWithDelta( 10.0, $back[1], 1e-9 );
	}
}
