<?php
/**
 * A rule that finds nothing and counts how often the rules are run.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Domain;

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

/**
 * Put last in the standard rules, it is asked once each time the engine runs the rules over a set of picks, so a test
 * can hold how many times a caller has the engine judge (the 1.14.0 rotation's ROT-D-1 and ROT-D-2).
 */
final class CountingRule implements Rule {

	/**
	 * How many times the rules have been run.
	 *
	 * @var int
	 */
	public int $runs = 0;

	/**
	 * The standard engine, R1 to R6, with a counter after them.
	 *
	 * @return array{FitEngine, self}
	 */
	public static function engine(): array {
		$counter = new self();
		return array( new FitEngine( new RuleSet( array( new DeckWidthRule(), new MountingRule(), new WheelClearanceRule(), new BoltLengthRule(), new BearingRule(), new GripRule(), $counter ) ) ), $counter );
	}

	public function id(): RuleId {
		return RuleId::R1;
	}

	public function check( Picks $picks, RuleSettings $settings ): array {
		++$this->runs;
		return array();
	}

	/**
	 * @return list<string>
	 */
	public function slots(): array {
		return array();
	}
}
