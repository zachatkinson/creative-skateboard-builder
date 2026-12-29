<?php
/**
 * Where a board's wheels sit, and whether anything hangs under its deck.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Picture;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Picture\Board;
use CreativeBranding\SkateboardBuilder\Domain\Picture\WheelPlaces;
use CreativeBranding\SkateboardBuilder\Domain\Picture\WheelSide;
use CreativeBranding\SkateboardBuilder\Domain\Spec\SpecKey;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 whole read's DOM-25 and DOM-26: the picture and the scene each wrote the four wheels' places in their
 * order, and each its own "something hangs under the deck".
 */
final class WheelPlacesTest extends TestCase {

	public function test_the_nose_pair_first_and_each_pairs_left_first(): void {
		$board = Board::of( Builds::complete() );
		self::assertNotNull( $board );
		$side = WheelSide::of( $board );
		self::assertGreaterThan( 0, $side );
		self::assertGreaterThan( 0, $board->out );
		self::assertSame(
			array(
				array( -$side, $board->out ),
				array( $side, $board->out ),
				array( -$side, -$board->out ),
				array( $side, -$board->out ),
			),
			WheelPlaces::of( $board )
		);
	}

	public function test_trucks_or_wheels_hang_under_the_deck(): void {
		self::assertFalse( WheelPlaces::hangs( null, null ) );
		self::assertTrue( WheelPlaces::hangs( Builds::truck( '149' ), null ) );
		self::assertTrue( WheelPlaces::hangs( null, Builds::wheel( '54' ) ) );
		self::assertTrue( WheelPlaces::hangs( Builds::truck( '149' ), Builds::wheel( '54' ) ) );
		$deck = Picks::none()->with( SlotKey::DECK, Builds::deck() );
		self::assertNotContains( SpecKey::AxleWidth, Board::of( $deck )->assumed ?? array(), 'a deck alone assumes no axle' );
		self::assertContains( SpecKey::AxleWidth, Board::of( $deck->with( SlotKey::WHEELS, Builds::wheel( '54' ) ) )->assumed ?? array(), 'wheels alone hang on trucks of an assumed axle' );
	}

	public function test_the_picture_and_the_scene_read_both_here(): void {
		self::assertSame( array( 'Domain/Picture/WheelPlaces.php' ), SourceCode::matching( '/foreach\s*\(\s*array\(\s*\$\w+(->out)?,\s*-\$\w+(->out)?\s*\)\s*as\s*\$\w+\s*\)\s*\{\s*foreach\s*\(\s*array\(\s*-\$side,\s*\$side\s*\)/' ) );
		self::assertSame( array( 'Domain/Picture/WheelPlaces.php' ), SourceCode::matching( '/null\s*!==\s*\$trucks\s*\|\|\s*null\s*!==\s*\$(board->)?wheels/' ) );
	}
}
