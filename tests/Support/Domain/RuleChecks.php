<?php
/**
 * A rule's findings for the parts picked, for the rules' tests.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Support\Domain;

use CreativeBranding\SkateboardBuilder\Domain\Kit\Part;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Finding;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Rule;
use CreativeBranding\SkateboardBuilder\Domain\Kit\RuleSettings;

/**
 * The one way the rules' tests ask a rule, which each wrote of its own (the 1.11.0 release audit's ALL-K3-11): the
 * parts picked, a slot left empty by null, under the kit's settings or the defaults.
 */
final class RuleChecks {

	/**
	 * The rule's findings.
	 *
	 * @param Rule                     $rule     The rule.
	 * @param array<string, Part|null> $parts    The parts by slot; null leaves the slot empty.
	 * @param RuleSettings|null        $settings The kit's rule settings, or the defaults.
	 * @return list<Finding>
	 */
	public static function of( Rule $rule, array $parts, ?RuleSettings $settings = null ): array {
		return $rule->check( Parts::picks( array_filter( $parts ) ), $settings ?? RuleSettings::fromDocument( RuleSettings::DEFAULTS ) );
	}
}
