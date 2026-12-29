<?php
/**
 * The scene over any deck: its outline adds up and it is mirrored.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Scene;

use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Scene\Scene;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The 1.14.0 audit's TDOM-E2: the scene's outline and its symmetry were held by sixteen rows. A seeded walk (Mt19937,
 * seed 41) over decks from 6 to 11 in wide and 20 to 37 in long, any wheelbase, the nose and the tail given or not and
 * past what the deck has, and any truck and wheel: the nose and the tail are never negative, with the outer holes'
 * span they are the deck's length where the span fits in it, the holes and the wheels mirror across the deck's middle
 * line, and the trucks and their wheels stand as far each side of the middle. In the group `invariant`, which the
 * domain's path coverage and Infection leave out (D-059); SceneTest pins the cases.
 */
#[Group( 'invariant' )]
final class SceneWalkTest extends TestCase {

	/**
	 * A length in inches between two, in ten-thousandths.
	 *
	 * @param Randomizer $random The walk's randomness.
	 * @param int        $least  The least.
	 * @param int        $most   The most.
	 */
	private static function inches( Randomizer $random, int $least, int $most ): string {
		return Measure::inches( $random->getInt( $least, $most ) )->decimal();
	}

	public function test_any_decks_outline_adds_up_and_the_board_is_mirrored(): void {
		$random = new Randomizer( new Mt19937( 41 ) );
		$sizes  = array( '129', '139', '144', '149', '159', '169', '215' );
		for ( $run = 0; $run < 1000; ++$run ) {
			$specs = array(
				'deck_width'  => self::inches( $random, 60000, 110000 ),
				'deck_length' => self::inches( $random, 200000, 370000 ),
				'wheelbase'   => self::inches( $random, 110000, 200000 ),
			);
			$specs += 0 === $random->getInt( 0, 1 ) ? array() : array( 'nose_length' => self::inches( $random, 1, 200000 ) );
			$specs += 0 === $random->getInt( 0, 1 ) ? array() : array( 'tail_length' => self::inches( $random, 1, 200000 ) );
			$scene  = Scene::of(
				Parts::picks(
					array(
						SlotKey::DECK   => Parts::of( $specs, 101 ),
						SlotKey::TRUCKS => Parts::indy( $sizes[ $random->getInt( 0, count( $sizes ) - 1 ) ] ),
						SlotKey::WHEELS => Parts::of(
							array(
								'wheel_diameter' => Measure::millimetres( $random->getInt( 450000, 650000 ) )->decimal(),
								'wheel_width'    => Measure::millimetres( $random->getInt( 250000, 450000 ) )->decimal(),
							),
							303
						),
					)
				)
			);
			$said   = "seed 41, run {$run}: " . (string) json_encode( $specs );
			self::assertNotNull( $scene, $said );
			$deck   = $scene->deck;
			$points = $deck['holes']['points'];
			$along  = array_column( $points, 0 );
			$span   = max( $along ) - min( $along );
			self::assertGreaterThanOrEqual( 0, $deck['nose'], $said . ': nose' );
			self::assertGreaterThanOrEqual( 0, $deck['tail'], $said . ': tail' );
			if ( $span <= $deck['length'] ) {
				self::assertSame( $deck['length'], $deck['nose'] + $deck['tail'] + $span, $said . ': nose, tail and the span are the length' );
			}
			self::assertEqualsCanonicalizing( $points, array_map( static fn( array $point ): array => array( $point[0], -$point[1] ), $points ), $said . ': the holes mirror across' );
			$places = $scene->wheels['places'] ?? array();
			self::assertCount( 4, $places, $said );
			self::assertEqualsCanonicalizing( $places, array_map( static fn( array $place ): array => array( $place[0], -$place[1], $place[2] ), $places ), $said . ': the wheels mirror across' );
			$centres = $scene->trucks['centres'] ?? array();
			self::assertCount( 2, $centres, $said );
			self::assertSame( 0, $centres[0][0] + $centres[1][0], $said . ': the trucks as far each side of the middle' );
			self::assertEqualsCanonicalizing( array_column( $centres, 0 ), array_values( array_unique( array_column( $places, 0 ) ) ), $said . ': the wheels on the axles' );
		}
	}
}
