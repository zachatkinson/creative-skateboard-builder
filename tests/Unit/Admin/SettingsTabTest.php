<?php
/**
 * The Builder tab's ID, written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B2-10 (D-2339): the tab the page registers is the tab whose script the hooks load.
 */
final class SettingsTabTest extends TestCase {

	public function test_the_page_and_its_script_name_the_tab_by_one_constant(): void {
		foreach ( array( 'SettingsPage.php', 'SettingsHooks.php' ) as $file ) {
			$code = (string) file_get_contents( dirname( __DIR__, 3 ) . '/src/Admin/' . $file );
			self::assertStringContainsString( 'SettingsTab::ID', $code, $file );
			self::assertStringNotContainsString( "'cbuild'", $code, $file );
		}
	}
}
