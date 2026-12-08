<?php
/**
 * AUDIT.md's exceptions name every file allowed SQL on WordPress's tables.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 audit's COH-D-12 (merged with ALL-H5-1, D-2442): gate 22 lets `tools/core-tables-allowed.txt`'s files read
 * WordPress's tables, and AUDIT.md's "exceptions, and only these" named one of its two, leaving out `Uninstaller` (D-2036).
 */
final class AuditCoreTablesTest extends TestCase {

	private const ROOT = __DIR__ . '/../../';

	public function test_the_core_tables_exception_names_each_allowed_file_and_its_decision(): void {
		$audit = (string) file_get_contents( self::ROOT . 'docs/AUDIT.md' );
		self::assertSame( 1, preg_match( "/^- \\*\\*SQL on WordPress's tables:\\*\\*.*$/m", $audit, $line ) );
		$allowed = 0;
		foreach ( file( self::ROOT . 'tools/core-tables-allowed.txt', FILE_IGNORE_NEW_LINES ) ?: array() as $row ) {
			if ( '' === trim( $row ) || str_starts_with( $row, '#' ) ) {
				continue;
			}
			[ $file, $decision ] = explode( ' ', $row, 3 );
			self::assertStringContainsString( '`' . basename( $file, '.php' ) . '`', $line[0], "{$file} is allowed by gate 22 and not named" );
			self::assertStringContainsString( $decision, $line[0], "{$file}'s decision" );
			++$allowed;
		}
		self::assertGreaterThan( 0, $allowed );
	}
}
