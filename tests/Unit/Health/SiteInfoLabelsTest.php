<?php
/**
 * Site Health's graphics section says each setting by the settings card's own label.
 *
 * @package CreativeBranding\SkateboardBuilder\Tests
 */

declare( strict_types=1 );

namespace CreativeBranding\SkateboardBuilder\Tests\Unit\Health;

use PHPUnit\Framework\TestCase;

/**
 * The 1.11.0 audit's ALL-F-6 (D-3418): `SiteInfo::graphicsInfo()` wrote again five labels `GraphicTermFields` holds,
 * where `printInfo()` reads the card's. A label written in both could be changed in one.
 */
final class SiteInfoLabelsTest extends TestCase {

	public function test_no_label_of_the_graphics_settings_is_written_again_in_site_health(): void {
		$root = dirname( __DIR__, 3 );
		preg_match_all( "/'label' => __\\( '([^']+)'/", (string) file_get_contents( $root . '/src/Admin/Settings/GraphicTermFields.php' ), $labels );
		self::assertNotEmpty( $labels[1] );
		$site = (string) file_get_contents( $root . '/src/Health/SiteInfo.php' );
		$again = array_values( array_filter( $labels[1], static fn( string $label ): bool => str_contains( $site, "'" . $label . "'" ) ) );
		self::assertSame( array(), $again );
	}

	/**
	 * The 1.11.0 release audit's D-2 (D-3562): `settingsInfo()` wrote again the terms' labels `Terms` holds, the
	 * source order's `TabForm` held (now `SourceOrderWords`), and the coupons' choices `Choices` holds. Every label and
	 * choice those write is read, not written, in Site Health.
	 */
	public function test_no_word_of_the_shop_s_terms_is_written_again_in_site_health(): void {
		$root  = dirname( __DIR__, 3 );
		$words = array();
		foreach ( array( 'Terms', 'TabForm', 'SourceOrderWords', 'Choices' ) as $class ) {
			preg_match_all( "/__\\(\\s*'((?:[^'\\\\]|\\\\.)+)'/", (string) file_get_contents( $root . '/src/Admin/Settings/' . $class . '.php' ), $found );
			$words = array_merge( $words, $found[1] );
		}
		self::assertContains( 'Which source wins', $words );
		self::assertContains( 'Build discount (%)', $words );
		self::assertContains( 'The kit alone', $words );
		$site  = (string) file_get_contents( $root . '/src/Health/SiteInfo.php' );
		$again = array_values( array_unique( array_filter( $words, static fn( string $word ): bool => str_contains( $site, "'" . $word . "'" ) ) ) );
		self::assertSame( array(), $again );
	}

	// The 1.14.0 audit's ADM-409: the Settings tab's terms are built once for the Info tab's lists, not once a list.
	public function test_the_settings_terms_are_built_once_a_read(): void {
		self::assertSame( 1, substr_count( \CreativeBranding\SkateboardBuilder\Tests\Support\SourceCode::code( 'src/Health/SiteInfo.php' ), 'Terms::described()' ) );
	}
}
