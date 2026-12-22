<?php
/**
 * The build abilities' severities.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Abilities;

use CreativeBranding\SkateboardBuilder\Abilities\CheckBuildAbility;
use CreativeBranding\SkateboardBuilder\Domain\Rule\Severity;
use CreativeBranding\SkateboardBuilder\Support\Cast;
use PHPUnit\Framework\TestCase;

/**
 * W6-3 of the 1.13.0 whole read (D-3920): a finding's severity in the check ability's answer is one of the domain's,
 * every one of them. A severity the domain adds would otherwise be answered, and WordPress would refuse the ability's
 * own answer against its schema.
 */
final class BuildAbilitySeverityTest extends TestCase {

	public function test_a_findings_severity_is_each_of_the_domains_and_no_other(): void {
		$schema   = CheckBuildAbility::outputSchema();
		$problem  = Cast::map( Cast::map( Cast::map( Cast::map( $schema['properties'] ?? null )['problems'] ?? null )['items'] ?? null )['properties'] ?? null );
		$message  = Cast::map( Cast::map( Cast::map( $problem['messages'] ?? null )['items'] ?? null )['properties'] ?? null );
		$severity = Cast::map( $message['severity'] ?? null );
		self::assertSame( array_map( static fn( Severity $severity ): string => $severity->value, Severity::cases() ), $severity['enum'] ?? null );
	}
}
