<?php
/**
 * PHPStan's check that the domain calls nothing of WordPress's.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use CreativeBranding\SkateboardBuilder\Tools\PHPStan\DomainFunctionsRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * D-1556: a WordPress function in the domain is refused however it is written, and PHP's own are not. The unit run's
 * shims (tests/Support/wp-shims.php) are what tell PHPStan these two exist, as WordPress's stubs do in composer analyse.
 *
 * @extends RuleTestCase<DomainFunctionsRule>
 */
final class DomainFunctionsRuleTest extends RuleTestCase {

	protected function getRule(): Rule {
		return new DomainFunctionsRule( self::createReflectionProvider() );
	}

	public function test_a_wordpress_function_is_refused_fully_qualified_unqualified_or_imported(): void {
		$this->analyse(
			array( __DIR__ . '/data/DomainCalls.php' ),
			array(
				array( 'esc_html() is not PHP\'s or the domain\'s. ' . DomainFunctionsRule::RULE, 24 ),
				array( 'apply_filters() is not PHP\'s or the domain\'s. ' . DomainFunctionsRule::RULE, 25 ),
				array( 'apply_filters() is not PHP\'s or the domain\'s. ' . DomainFunctionsRule::RULE, 26 ),
			)
		);
	}
}
