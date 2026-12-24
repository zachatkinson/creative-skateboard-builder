<?php
/**
 * The Builder tab's ID, written once.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.9.0 release audit's COH-B2-10 (D-2339): the tab the page registers is the tab whose script the hooks load.
 */
final class SettingsTabTest extends TestCase {

	public function test_the_page_and_its_script_name_the_tab_by_one_constant(): void {
		// From 1.13.0 the block's sidebar links to the tab by it too, where its script wrote the ID again (F3-7).
		// From 1.14.0 the Overview's setup list links to it for the print lead time (#391), and the tab's address is
		// written once, in Links::settingsUrl(), which the sidebar and the setup list read (the 1.14.0 audit's ADM-103).
		self::assertSame( array( 'Admin/Overview/Links.php', 'Admin/SettingsHooks.php', 'Admin/SettingsPage.php' ), SourceCode::holding( 'SettingsTab::ID' ) );
		// Every file of the admin, read by SourceCode, where a hand list of two was (the 1.11.0 release audit's
		// ALL-K3-12): the tab's ID, and the builder's menu page, which shares its value and is another thing.
		$written = array_values( array_filter( SourceCode::holding( "'cbuild'" ), static fn( string $file ): bool => str_starts_with( $file, 'Admin/' ) ) );
		self::assertSame( array( 'Admin/BuilderHooks.php', 'Admin/SettingsTab.php' ), $written, 'BuilderHooks::PAGE and SettingsTab::ID' );
	}
}
