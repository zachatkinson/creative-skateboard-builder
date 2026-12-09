<?php
/**
 * The fit engine's work, counted.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Domain\Fit;

use CreativeBranding\SkateboardBuilder\Domain\Fit\FitEngine;
use CreativeBranding\SkateboardBuilder\Domain\Kit\Picks;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;
use CreativeBranding\SkateboardBuilder\Domain\Rule\BearingRule;
use CreativeBranding\SkateboardBuilder\Domain\Rule\BoltLengthRule;
use CreativeBranding\SkateboardBuilder\Domain\Rule\DeckWidthRule;
use CreativeBranding\SkateboardBuilder\Domain\Rule\GripRule;
use CreativeBranding\SkateboardBuilder\Domain\Rule\MountingRule;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Rule;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleId;
use CreativeBranding\SkateboardBuilder\Domain\Rule\RuleSet;
use CreativeBranding\SkateboardBuilder\Domain\Rule\WheelClearanceRule;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Builds;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\Catalogue;
use CreativeBranding\SkateboardBuilder\Tests\Support\Domain\KitDocuments;
use PHPUnit\Framework\TestCase;

/**
 * The engine's work grows in step with the candidates, counted rather than timed, so the unit suite holds it on a
 * loaded machine as on a quiet one (#272, D-2610). Each rule the kit has on reads each candidate once: four times the
 * candidates is four times the reads, never more. The wall time stays in `composer test:benchmark`
 * (FitEngineBenchmarkTest), against the machine's measured speed.
 */
final class FitEngineOperationsTest extends TestCase {

	/**
	 * How many times the rules were asked, by slot of the candidates being judged.
	 *
	 * @var array<string, int>
	 */
	private array $reads = array();

	/**
	 * The slot being judged.
	 */
	private string $judging = '';

	/**
	 * The standard rules, each counting the times it is asked.
	 */
	private function engine(): FitEngine {
		$count = function (): void {
			$this->reads[ $this->judging ] = ( $this->reads[ $this->judging ] ?? 0 ) + 1;
		};
		$rules = array_map(
			static fn( Rule $rule ): Rule => new class( $rule, $count ) implements Rule {
				/**
				 * Constructor.
				 *
				 * @param Rule     $rule  The rule counted.
				 * @param \Closure $count What counts a read.
				 */
				public function __construct( private readonly Rule $rule, private readonly \Closure $count ) {}

				public function id(): RuleId {
					return $this->rule->id();
				}

				public function check( Picks $picks, RuleSettings $settings ): array {
					( $this->count )();
					return $this->rule->check( $picks, $settings );
				}

				public function slots(): array {
					return $this->rule->slots();
				}
			},
			array( new DeckWidthRule(), new MountingRule(), new WheelClearanceRule(), new BoltLengthRule(), new BearingRule(), new GripRule() )
		);
		return new FitEngine( new RuleSet( $rules ) );
	}

	/**
	 * The rules' reads by slot, each slot's candidates judged once against a complete build.
	 *
	 * @param int $candidates The candidates a slot.
	 * @return array<string, int>
	 */
	private function reads( int $candidates ): array {
		$engine      = $this->engine();
		$kit         = KitDocuments::kit();
		$this->reads = array();
		foreach ( Catalogue::generate( 7, $candidates ) as $slot => $parts ) {
			$this->judging = $slot;
			$options       = $engine->options( $kit, $slot, Builds::complete(), $parts );
			self::assertCount( $candidates, array( ...$options->offered, ...$options->hidden ) );
		}
		return $this->reads;
	}

	public function test_each_rule_reads_each_candidate_once_so_the_work_grows_in_step_with_the_candidates(): void {
		$at500  = $this->reads( 500 );
		$at2000 = $this->reads( 2000 );
		self::assertCount( 7, $at500 );
		foreach ( $at500 as $slot => $reads ) {
			// The kit has all six rules on: each candidate is read by each, once.
			self::assertSame( 500 * 6, $reads, $slot );
			self::assertSame( 4 * $reads, $at2000[ $slot ], $slot );
		}
	}
}
