<?php
/**
 * The must-use plugin the plugin writes on a network.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Install;

use CreativeBranding\SkateboardBuilder\Domain\Graphic\GraphicStem;
use CreativeBranding\SkateboardBuilder\Install\NetworkFile;
use CreativeBranding\SkateboardBuilder\Install\NetworkFileMark;
use CreativeBranding\SkateboardBuilder\Support\GraphicNameKey;
use PHPUnit\Framework\TestCase;

/**
 * TEST-1 (D-2018): NetworkFile::inPlace() holds a network's file to content() byte for byte, so a byte changed rewrites
 * the file on every network. The file is held here as it is written; what it does on a network is InstallHooksTest's
 * and UninstallTest's in wp-env, and writing it WordPress's filesystem's.
 */
final class NetworkFileTest extends TestCase {

	public function test_the_file_is_written_as_every_network_holds_it(): void {
		$held = file_get_contents( dirname( __DIR__, 2 ) . '/Fixtures/network-file.php.txt' );
		self::assertSame( $held, NetworkFile::content() );
	}

	// The 1.13.0 whole read's W5-7 (D-3912): remove() finds the file by the mark, so the mark is the one every release
	// since 0.8.0 wrote, in the description content() writes.
	public function test_the_mark_the_uninstall_looks_for_is_the_one_every_release_wrote(): void {
		self::assertSame( 'Written by Creative Skateboard Builder', NetworkFileMark::TEXT );
		self::assertStringContainsString( "\n * Description: " . NetworkFileMark::TEXT . ' on a network, ', NetworkFile::content() );
	}

	public function test_the_file_is_php_that_names_every_table_of_the_plugins(): void {
		$content = NetworkFile::content();
		self::assertNotFalse( token_get_all( $content, TOKEN_PARSE ) );
		self::assertStringContainsString( "foreach ( array( 'cbuild_specs', 'cbuild_builds', 'cbuild_parts' ) as \$table ) {", $content );
		self::assertStringStartsWith( "<?php\n/**\n * Plugin Name: Creative Skateboard Builder, network deletions\n", $content );
	}

	public function test_the_file_names_a_graphic_by_the_stem_the_plugin_stores_it_under(): void {
		// A4's lane audit, F6 (D-2703): the key's pattern, the HMAC and its length are the plugin's own, interpolated.
		$content = NetworkFile::content();
		self::assertSame( '[0-9a-f]{64}', GraphicNameKey::PATTERN );
		// Mirrored in Support, which uninstall.php loads below the floor (gate 39), and held to the domain's here.
		self::assertSame( GraphicStem::ALGO, GraphicNameKey::ALGO );
		self::assertSame( strlen( GraphicStem::of( 'token', 'key' ) ), GraphicNameKey::DIGITS );
		self::assertStringContainsString( "preg_match( '/\\A" . GraphicNameKey::PATTERN . "\\z/', \$key )", $content );
		self::assertStringContainsString( "substr( hash_hmac( '" . GraphicStem::ALGO . "', \$post->post_name, \$key ), 0, " . GraphicNameKey::DIGITS . ' )', $content );
	}
}
