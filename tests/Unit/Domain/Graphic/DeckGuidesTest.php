<?php
/**
 * DeckSize and Outline: the editor's guides.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Graphic;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\DeckSize;
use CreativeBranding\SkateboardBuilder\Domain\Graphic\Outline;
use PHPUnit\Framework\TestCase;

/**
 * The cut line, the bleed 1/8 in past it, the safe area 1/4 in inside it and the truck holes, drawn from the chosen
 * deck's own width, length, nose, tail and wheelbase, the 3D view's outline (spec: The editor (A2), Guides).
 */
final class DeckGuidesTest extends TestCase {

	/** An 8.25 by 32 in deck, in micrometres. */
	private const int WIDTH = 209550;

	private const int LENGTH = 812800;

	public function test_the_cut_line_is_the_decks_own_outline_and_the_bleed_and_safe_area_follow_it(): void {
		$deck = new DeckSize( self::WIDTH, self::LENGTH, array() );
		self::assertEquals( new Outline( self::WIDTH, self::LENGTH ), $deck->cut() );
		self::assertEquals( new Outline( self::WIDTH + 6350, self::LENGTH + 6350 ), $deck->bleed(), '1/8 in past the cut line on every side' );
		self::assertEquals( new Outline( self::WIDTH - 12700, self::LENGTH - 12700 ), $deck->safe(), '1/4 in inside it on every side' );
		self::assertSame( 3175, DeckSize::BLEED );
		self::assertSame( 6350, DeckSize::SAFE );
	}

	// D-2511: the bleed is the shop's `graphic_print_bleed`, in micrometres, where it is given; 1/8 in where not.
	public function test_the_bleed_is_the_one_given_and_an_eighth_of_an_inch_otherwise(): void {
		self::assertEquals( new Outline( self::WIDTH + 12700, self::LENGTH + 12700 ), ( new DeckSize( self::WIDTH, self::LENGTH, array(), 6350 ) )->bleed() );
		self::assertEquals( new Outline( self::WIDTH, self::LENGTH ), ( new DeckSize( self::WIDTH, self::LENGTH, array(), 0 ) )->bleed(), 'none: the cut line' );
		self::assertEquals( new Outline( self::WIDTH + 6350, self::LENGTH + 6350 ), ( new DeckSize( self::WIDTH, self::LENGTH, array() ) )->bleed() );
		$scene = array(
			'width'  => self::WIDTH,
			'length' => self::LENGTH,
			'middle' => 0,
			'holes'  => array( 'points' => array() ),
		);
		self::assertEquals( new DeckSize( self::WIDTH, self::LENGTH, array(), 6350 ), DeckSize::ofScene( $scene, 6350 ) );
		self::assertEquals( new DeckSize( self::WIDTH, self::LENGTH, array() ), DeckSize::ofScene( $scene ) );
	}

	public function test_an_outlines_ends_are_round_as_the_3d_views_are(): void {
		self::assertSame( 104775, ( new Outline( self::WIDTH, self::LENGTH ) )->round() );
		self::assertSame( 50, ( new Outline( 300, 100 ) )->round(), 'a shape wider than it is long rounds by its length' );
		self::assertSame( 50, ( new Outline( 101, 100 ) )->round() );
		self::assertSame( 50, ( new Outline( 100, 101 ) )->round() );
	}

	public function test_a_point_is_inside_an_outline_between_its_rails_and_within_its_round_ends(): void {
		$outline = new Outline( 200, 1000 );
		self::assertTrue( $outline->contains( 0, 0 ) );
		self::assertTrue( $outline->contains( 100, 0 ), 'on a rail' );
		self::assertTrue( $outline->contains( -100, 400 ), 'on a rail where the round end starts' );
		self::assertFalse( $outline->contains( 101, 0 ) );
		self::assertFalse( $outline->contains( -101, 0 ) );
		self::assertTrue( $outline->contains( 0, 500 ), 'the tip of the tail' );
		self::assertTrue( $outline->contains( 0, -500 ), 'the tip of the nose' );
		self::assertFalse( $outline->contains( 0, 501 ) );
		self::assertFalse( $outline->contains( 0, -501 ) );
		// 60 across and 480 along is 80 past the end's start, and 60² + 80² is 100²: on the curve.
		self::assertTrue( $outline->contains( 60, 480 ) );
		self::assertTrue( $outline->contains( -60, -480 ) );
		self::assertFalse( $outline->contains( 61, 480 ) );
		self::assertFalse( $outline->contains( 60, -481 ) );
		self::assertFalse( $outline->contains( 100, 401 ), 'a rail point past where the round end starts' );
	}

	public function test_the_holes_are_measured_from_the_decks_middle_with_the_nose_up(): void {
		// The 3D view's deck: the holes from the trucks' midpoint, +x to the nose; a 7 in nose and a 6.5 in tail.
		$deck = DeckSize::ofScene(
			array(
				'width'  => self::WIDTH,
				'length' => self::LENGTH,
				'nose'   => 177800,
				// The scene's: 186,689 + 177,800 - 406,400 (COH-13, D-2295).
				'middle' => -41911,
				'holes'  => array(
					'points' => array( array( 186689, -26987 ), array( 186689, 26987 ), array( -186689, 26987 ), array( -232409, -26987 ) ),
				),
			)
		);
		self::assertSame( self::WIDTH, $deck->width );
		self::assertSame( self::LENGTH, $deck->length );
		// The nose's tip is 186,689 + 177,800 = 364,489 from the trucks' midpoint, so the middle, 406,400 behind it, is
		// 41,911 toward the tail of the midpoint. A hole toward the nose is up, its along negative.
		self::assertSame(
			array( array( -26987, -228600 ), array( 26987, -228600 ), array( 26987, 144778 ), array( -26987, 190498 ) ),
			$deck->holes
		);
	}

	public function test_a_deck_with_no_holes_is_centred_on_the_trucks_midpoint(): void {
		$deck = DeckSize::ofScene(
			array(
				'width'  => self::WIDTH,
				'length' => self::LENGTH,
				'nose'   => 177800,
				'middle' => -41911,
				'holes'  => array( 'points' => array() ),
			)
		);
		// Its sizes as the scene gives them, and no holes for the middle to place (D-2455).
		self::assertEquals( new DeckSize( self::WIDTH, self::LENGTH, array() ), $deck );
	}

	// COH-13 (D-2295): the editor's holes are placed from the middle the scene gives, the one the 3D view draws from.
	public function test_the_holes_are_placed_from_the_middle_the_scene_gives(): void {
		$deck = DeckSize::ofScene(
			array(
				'width'  => self::WIDTH,
				'length' => self::LENGTH,
				'nose'   => 177800,
				'middle' => 0,
				'holes'  => array( 'points' => array( array( 186689, -26987 ) ) ),
			)
		);
		self::assertSame( array( array( -26987, -186689 ) ), $deck->holes );
	}
}
