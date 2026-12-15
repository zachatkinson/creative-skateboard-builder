<?php
/**
 * The Build tab's script names the tab's panel and IDs as the server does.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Admin\BuildTab;

use CreativeBranding\SkateboardBuilder\Admin\BuildTab;
use CreativeBranding\SkateboardBuilder\Admin\BuildTab\Cards;
use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's D-4 (D-3564): `assets/src/admin/build-link.ts` wrote the Build tab's panel and its IDs'
 * prefix, and its pattern for an address wrote the prefix a second time, with nothing tying either to
 * `BuildTab::PANEL` and `Cards::IDS`. TypeScript can't read PHP's constants, so this holds the script's one copy of
 * each to the server's, and its pattern to that copy.
 */
final class BuildLinkTest extends TestCase {

	public function test_the_script_names_the_panel_and_the_ids_once_as_the_server_does(): void {
		// The script's code, its comments left out: they give example addresses.
		$script = (string) preg_replace( '~/\*.*?\*/|^\s*//[^\n]*~ms', '', SourceCode::code( 'assets/src/admin/build-link.ts' ) );
		self::assertStringContainsString( "PANEL = '" . BuildTab::PANEL . "';", $script );
		self::assertStringContainsString( "IDS = '" . Cards::IDS . "';", $script );
		self::assertSame( 1, substr_count( $script, Cards::IDS ), 'the script writes the IDs\' prefix once' );
	}
}
