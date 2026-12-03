<?php
/**
 * PHPStan's check that the domain throws only its own exceptions.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use CreativeBranding\SkateboardBuilder\Tools\PHPStan\DomainThrowsRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * D-1557: PHP's exception under an alias is refused, and the domain's own is not.
 *
 * @extends RuleTestCase<DomainThrowsRule>
 */
final class DomainThrowsRuleTest extends RuleTestCase {

	protected function getRule(): Rule {
		return new DomainThrowsRule();
	}

	public function test_an_aliased_exception_of_phps_is_refused_and_the_domains_own_is_not(): void {
		$this->analyse( array( __DIR__ . '/data/DomainThrows.php' ), array( array( 'InvalidArgumentException is thrown in the domain. ' . DomainThrowsRule::RULE, 30 ) ) );
	}
}
