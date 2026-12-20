<?php
/**
 * The numbers WP-CLI prints.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cli;

use PHPUnit\Framework\TestCase;

/**
 * I18N-5 (the 1.12.0 release audit, D-3742): a terminal shows WordPress's `&nbsp;` as written, so each command asks
 * `PlainNumber` for a number. Covers the commands' source, not their output: `CliTest` runs them against a double of
 * WP-CLI with counts under 1,000, which carry no separator.
 */
final class CliNumbersTest extends TestCase {

	public function test_no_command_asks_wordpress_for_a_number_directly(): void {
		foreach ( (array) glob( __DIR__ . '/../../../src/Cli/*.php' ) as $file ) {
			self::assertStringNotContainsString( 'number_format_i18n(', (string) file_get_contents( (string) $file ), basename( (string) $file ) );
		}
	}
}
