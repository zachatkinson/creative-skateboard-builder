<?php
/**
 * The import command counts the rows it cannot read as the screen does.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Cli;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.14.0 audit's ADM-502 and ADM-512: the dry run counts its refused rows by `RefusedRows::count()`, as the
 * Import screen does, and the dry run and the run each say their summary in a method of their own. What the command
 * prints is the CLI's integration tests'.
 */
final class SpecsImportCountsTest extends TestCase {

	public function test_the_dry_run_counts_its_refused_rows_as_the_screen_does(): void {
		$code = SourceCode::code( 'src/Cli/SpecsCommand.php' );
		self::assertStringNotContainsString( "\$summary['rows']", $code );
		self::assertSame( 2, substr_count( $code, 'RefusedRows::count(' ) );
		self::assertStringContainsString( 'private function dryRun(', $code );
	}
}
