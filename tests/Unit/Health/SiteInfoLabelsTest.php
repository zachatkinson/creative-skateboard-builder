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
}
