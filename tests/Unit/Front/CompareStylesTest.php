<?php
/**
 * The compare's own rules.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Front;

use CreativeBranding\SkateboardBuilder\Front\CompareStyles;
use PHPUnit\Framework\TestCase;

/**
 * C-87 (D-1353): the compare's CSS is the compare's, not the account hooks'.
 */
final class CompareStylesTest extends TestCase {

	public function test_every_rule_is_the_compares(): void {
		$rules = preg_split( '/}(?=\.|@)/', CompareStyles::RULES );
		self::assertIsArray( $rules );
		self::assertGreaterThan( 10, count( $rules ) );
		foreach ( $rules as $rule ) {
			self::assertMatchesRegularExpression( '/^(@container \([^)]*\)\{)?\.cbuild-compare/', $rule );
		}
		self::assertStringContainsString( '.cbuild-compare__lowest{', CompareStyles::RULES );
	}
}
