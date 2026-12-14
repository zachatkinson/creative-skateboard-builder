<?php
/**
 * The REST arguments take a slot's key by the domain's pattern (COH-8, D-1740).
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Rest;

use CreativeBranding\SkateboardBuilder\Domain\Kit\KeyPattern;
use CreativeBranding\SkateboardBuilder\Rest\BuildArguments;
use PHPUnit\Framework\TestCase;

/**
 * Apart from the domain's own test, which runs with no WordPress and so may not load a class of the REST layer.
 */
final class BuildArgumentsKeyTest extends TestCase {

	public function test_the_rest_arguments_hold_the_domains_pattern(): void {
		self::assertSame( KeyPattern::SCHEMA, BuildArguments::KEY );
	}
}
