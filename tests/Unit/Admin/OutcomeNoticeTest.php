<?php
/**
 * A screen's outcome notice, one partial.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;

/**
 * COH-D-14 (the 1.9.0 release audit; D-2366): what a screen's last form did is said in one partial, as a status, as
 * the Catalogue check says its own (role="status"), where the import and Spec tables each wrote their own copy
 * without it.
 */
final class OutcomeNoticeTest extends TestCase {

	private const ADMIN = __DIR__ . '/../../../templates/admin/';

	public function test_each_screen_says_its_outcome_through_one_partial(): void {
		$copied = array();
		foreach ( array( 'import.php', 'spec-table.php', 'spec-tables.php' ) as $file ) {
			$code = (string) file_get_contents( self::ADMIN . $file );
			if ( str_contains( $code, "\$failed ? 'notice-error'" ) || 1 !== substr_count( $code, "require __DIR__ . '/outcome.php';" ) ) {
				$copied[] = $file;
			}
		}
		self::assertSame( array(), $copied );
		self::assertStringContainsString( 'role="status"', (string) file_get_contents( self::ADMIN . 'outcome.php' ) );
	}
}
