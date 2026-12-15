<?php
/**
 * The sample shop says what the browser tests' reset takes from it.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Tools;

use CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode;
use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 release audit's G-1 (D-3591): the sample shop, run by hand, maps the deck's and the trucks' size
 * attributes in the shop's settings, and the browser tests' reset deletes the settings whole before every run, so a
 * walkthrough after a browser run found the sizes offered as choices of their own and nothing said why. The mapping is
 * the shop's setting, and the reset is right to take it; the sample shop's docblock says so, and to run it again.
 */
final class SampleShopTest extends TestCase {

	private const SHOP = 'tests/e2e/fixtures/sample-shop.php';

	public function test_the_reset_takes_the_settings_the_sample_shop_writes(): void {
		self::assertStringContainsString( "update_option( 'cbuild_settings'", SourceCode::code( self::SHOP ), 'the sample shop writes the mapping into the settings' );
		self::assertStringContainsString( 'delete_option( CreativeBranding\\SkateboardBuilder\\Support\\Options::SETTINGS );', SourceCode::code( 'tests/e2e/fixtures/reset.php' ), 'and the reset deletes them' );
	}

	public function test_the_sample_shops_docblock_says_to_run_it_again_after_a_browser_run(): void {
		self::assertSame( 1, preg_match( '~^/\*\*(.*?)\*/~sm', (string) file_get_contents( SourceCode::path( self::SHOP ) ), $doc ) );
		$said = (string) preg_replace( '/\s*\*\s*/', ' ', $doc[1] );
		self::assertStringContainsString( 'reset.php', $said );
		self::assertStringContainsString( 'run it again', $said );
	}
}
