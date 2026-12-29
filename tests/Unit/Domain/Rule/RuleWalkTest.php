<?php
/**
 * The rules over any tolerance and any part: looser settings and a better part are never worse.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Rule;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Kit\SlotKey;
use CreativeBranding\SkateboardBuilder\Domain\Measure\Measure;
use CreativeBranding\SkateboardBuilder\Domain\Rule\BoltLengthRule;
use CreativeBranding\SkateboardBuilder\Domain\Rule\DeckWidthRule;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MessageCode;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Rule;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Domain\Rule\WheelClearanceRule;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Parts;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\RuleChecks;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * The 1.14.0 audit's TDOM-B3: R1, R3 and R4 were pinned at each edge under the default settings or one loosened
 * document, where the tolerances are the shop's settings. Seeded walks (Mt19937, the seed in each test) over random
 * tolerances and measures: a looser tolerance or a wider gap allowed is never more severe, a thicker riser is never worse
 * for R3 nor better for R4's too short, and a longer bolt never too short where a shorter one is not. They hold the
 * rules' order, not their edges, which the rules' own tests pin. In the group `invariant`, which the domain's path
 * coverage and Infection leave out (D-059).
 */
#[Group( 'invariant' )]
final class RuleWalkTest extends TestCase {

	/** How many cases each walk takes. */
	private const int RUNS = 1000;

	/**
	 * A length in inches between two, in ten-thousandths, as a spec is typed.
	 *
	 * @param Randomizer $random The walk's randomness.
	 * @param int        $least  The least.
	 * @param int        $most   The most.
	 */
	private static function inches( Randomizer $random, int $least, int $most ): string {
		return Measure::inches( $random->getInt( $least, $most ) )->decimal();
	}

	/**
	 * The default settings with R1's figures replaced.
	 *
	 * @param array<string, string> $r1 R1's figures.
	 */
	private static function r1( array $r1 ): RuleSettings {
		$document       = RuleSettings::DEFAULTS;
		$document['r1'] = $r1 + $document['r1'];
		return RuleSettings::fromDocument( $document );
	}

	/**
	 * The worst of a rule's findings.
	 *
	 * @param Rule                     $rule     The rule.
	 * @param array<string, Part|null> $parts    The parts by slot.
	 * @param RuleSettings|null        $settings The settings, or the defaults.
	 */
	private static function worst( Rule $rule, array $parts, ?RuleSettings $settings = null ): Severity {
		return Finding::worst( RuleChecks::of( $rule, $parts, $settings ) );
	}

	/**
	 * Whether one severity is no worse than another.
	 *
	 * @param Severity $one   The one.
	 * @param Severity $other The other.
	 */
	private static function noWorse( Severity $one, Severity $other ): bool {
		return $one->worst( $other ) === $other;
	}

	public function test_r1_a_looser_tolerance_is_never_more_severe(): void {
		$random = new Randomizer( new Mt19937( 11 ) );
		$sizes  = array( '129', '139', '144', '149', '159', '169', '215' );
		for ( $run = 0; $run < self::RUNS; ++$run ) {
			$parts = array(
				SlotKey::DECK   => Parts::of( array( 'deck_width' => self::inches( $random, 70000, 105000 ) ) ),
				SlotKey::TRUCKS => Parts::indy( $sizes[ $random->getInt( 0, count( $sizes ) - 1 ) ] ),
			);
			$tight = $random->getInt( 0, 5000 );
			$loose = $random->getInt( $tight, 5000 );
			$said  = "seed 11, run {$run}: tolerances {$tight} and {$loose}";
			self::assertTrue( self::noWorse( self::worst( new DeckWidthRule(), $parts, self::r1( array( 'range_tolerance' => Measure::inches( $loose )->decimal() ) ) ), self::worst( new DeckWidthRule(), $parts, self::r1( array( 'range_tolerance' => Measure::inches( $tight )->decimal() ) ) ) ), $said );
		}
	}

	public function test_r1_an_axle_nearer_the_deck_or_a_wider_allowance_is_never_more_severe(): void {
		$random = new Randomizer( new Mt19937( 12 ) );
		for ( $run = 0; $run < self::RUNS; ++$run ) {
			$deck     = $random->getInt( 70000, 105000 );
			$side     = 0 === $random->getInt( 0, 1 ) ? 1 : -1;
			$near     = $random->getInt( 0, 10000 );
			$far      = $random->getInt( $near, 10000 );
			$fit      = $random->getInt( 0, 7500 );
			$warn     = $random->getInt( $fit, 10000 );
			$settings = self::r1(
				array(
					'axle_fit'  => Measure::inches( $fit )->decimal(),
					'axle_warn' => Measure::inches( $warn )->decimal(),
				)
			);
			$wider    = self::r1(
				array(
					'axle_fit'  => Measure::inches( $fit + $random->getInt( 0, 2500 ) )->decimal(),
					'axle_warn' => Measure::inches( $warn + $random->getInt( 2500, 5000 ) )->decimal(),
				)
			);
			$parts    = static fn( int $gap ): array => array(
				SlotKey::DECK   => Parts::of( array( 'deck_width' => Measure::inches( $deck )->decimal() ) ),
				SlotKey::TRUCKS => Parts::of( array( 'axle_width' => Measure::inches( $deck + $side * $gap )->decimal() ) ),
			);
			$said     = "seed 12, run {$run}: deck {$deck}, gaps {$near} and {$far}, fit {$fit}, warn {$warn}";
			self::assertTrue( self::noWorse( self::worst( new DeckWidthRule(), $parts( $near ), $settings ), self::worst( new DeckWidthRule(), $parts( $far ), $settings ) ), $said );
			self::assertTrue( self::noWorse( self::worst( new DeckWidthRule(), $parts( $far ), $wider ), self::worst( new DeckWidthRule(), $parts( $far ), $settings ) ), $said . ', widened' );
		}
	}

	public function test_r3_a_thicker_riser_or_a_higher_truck_limit_is_never_worse(): void {
		$random = new Randomizer( new Mt19937( 13 ) );
		for ( $run = 0; $run < self::RUNS; ++$run ) {
			$limit  = $random->getInt( 500000, 600000 );
			$higher = $random->getInt( $limit, 600000 );
			$wheel  = Parts::of( array( 'wheel_diameter' => Measure::millimetres( $random->getInt( 480000, 660000 ) )->decimal() ) );
			$thin   = $random->getInt( 0, 7500 );
			$thick  = $random->getInt( $thin, 7500 );
			$parts  = static fn( int $truck, int $riser ): array => array(
				SlotKey::TRUCKS => Parts::indy( '149', array( 'max_wheel' => Measure::millimetres( $truck )->decimal() ) ),
				SlotKey::WHEELS => $wheel,
				SlotKey::RISERS => 0 === $riser ? null : Parts::of( array( 'riser_thickness' => Measure::inches( $riser )->decimal() ) ),
			);
			$said   = "seed 13, run {$run}: limits {$limit} and {$higher}, risers {$thin} and {$thick}";
			self::assertTrue( self::noWorse( self::worst( new WheelClearanceRule(), $parts( $limit, $thick ) ), self::worst( new WheelClearanceRule(), $parts( $limit, $thin ) ) ), $said );
			self::assertTrue( self::noWorse( self::worst( new WheelClearanceRule(), $parts( $higher, $thin ) ), self::worst( new WheelClearanceRule(), $parts( $limit, $thin ) ) ), $said . ', the higher limit' );
		}
	}

	public function test_r4_a_thicker_riser_is_never_better_for_too_short_bolts_nor_a_longer_bolt_worse(): void {
		$random = new Randomizer( new Mt19937( 14 ) );
		for ( $run = 0; $run < self::RUNS; ++$run ) {
			$short = $random->getInt( 5000, 25000 );
			$long  = $random->getInt( $short, 25000 );
			$thin  = $random->getInt( 0, 7500 );
			$thick = $random->getInt( $thin, 7500 );
			$tooShort = static function ( int $bolt, int $riser ): bool {
				$findings = RuleChecks::of(
					new BoltLengthRule(),
					array(
						SlotKey::RISERS   => 0 === $riser ? null : Parts::of( array( 'riser_thickness' => Measure::inches( $riser )->decimal() ) ),
						SlotKey::HARDWARE => Parts::of( array( 'bolt_length' => Measure::inches( $bolt )->decimal() ) ),
					)
				);
				return in_array( MessageCode::BoltsTooShort, array_map( static fn( Finding $finding ): MessageCode => $finding->code, $findings ), true );
			};
			$said = "seed 14, run {$run}: bolts {$short} and {$long}, risers {$thin} and {$thick}";
			if ( $tooShort( $short, $thin ) ) {
				self::assertTrue( $tooShort( $short, $thick ), $said . ': too short on the thinner riser, so on the thicker' );
			}
			if ( ! $tooShort( $short, $thin ) ) {
				self::assertFalse( $tooShort( $long, $thin ), $said . ': long enough, so the longer bolt is' );
			}
		}
	}
}
